<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Money;

/**
 * Aturan harga grosir. Jumlah barang dijumlahkan per kelompok (galon dan karton terpisah,
 * merek boleh campur). Kelompok yang mencapai minimal memakai harga grosir.
 *
 * Aturan yang sama ada di resources/js/wholesale.js untuk tampilan kasir; hitungan di sini yang berlaku.
 */
class WholesaleService
{
    public const GROUPS = ['galon', 'karton'];

    public const LABEL = 'Grosir';

    private const KEY = 'wholesale';

    private const DEFAULT = [
        'enabled' => true,
        'min' => ['galon' => 10, 'karton' => 10],
        'units' => ['Galon' => 'galon', 'Karton' => 'karton', 'Pack' => 'karton'],
    ];

    /** @return array{enabled:bool, min:array<string,int>, units:array<string,string>} */
    public function rule(): array
    {
        return Setting::find(self::KEY)?->value ?? self::DEFAULT;
    }

    public function update(array $data, int $userId): array
    {
        $rule = [
            'enabled' => (bool) $data['enabled'],
            'min' => ['galon' => (int) $data['min']['galon'], 'karton' => (int) $data['min']['karton']],
            // Satuan yang tidak dihitung tidak disimpan.
            'units' => collect($data['units'])->whereNotNull('group')->pluck('group', 'name')->all(),
        ];
        Setting::updateOrCreate(['key' => self::KEY], ['value' => $rule, 'updated_by' => $userId]);

        return $rule;
    }

    /**
     * @param  list<array{unit:string, qty:int, retail:mixed, wholesale:mixed}>  $lines
     * @return list<array{cents:int, wholesale:bool}>
     */
    public function price(array $lines): array
    {
        $rule = $this->rule();
        $totals = array_fill_keys(self::GROUPS, 0);
        foreach ($lines as $line) {
            if ($group = $rule['units'][$line['unit']] ?? null) {
                $totals[$group] += $line['qty'];
            }
        }

        return array_map(function ($line) use ($rule, $totals) {
            $retail = Money::toCents($line['retail']);
            $wholesale = Money::toCents($line['wholesale']);
            $group = $rule['units'][$line['unit']] ?? null;
            $applies = $rule['enabled'] && $group && $totals[$group] >= $rule['min'][$group]
                && $wholesale > 0 && $wholesale < $retail;

            return ['cents' => $applies ? $wholesale : $retail, 'wholesale' => $applies];
        }, $lines);
    }
}
