<?php

namespace App\Repositories;

use App\Models\StockMutation;
use Illuminate\Database\Eloquent\Collection;

class StockMutationRepository implements StockMutationRepositoryInterface
{
    protected $model;

    public function __construct(StockMutation $stockMutation)
    {
        $this->model = $stockMutation;
        // Eager load relationships for better performance
        $this->model->with(['product', 'warehouse']);
    }

    /**
     * Baris 'transfer' adalah permohonan yang belum menggerakkan stok, jadi tidak dihitung
     * sebagai barang masuk atau keluar. Pergerakan nyatanya bertipe transfer_in / transfer_out.
     */
    public function all(?string $type = null)
    {
        return $this->model->with(['product', 'warehouse'])
            ->when($type === 'incoming', fn ($q) => $q->where('quantity', '>', 0)->where('reference_type', '!=', 'transfer'))
            ->when($type === 'outgoing', fn ($q) => $q->where('quantity', '<', 0)->where('reference_type', '!=', 'transfer'))
            ->when($type === 'transfer', fn ($q) => $q->whereIn('reference_type', ['transfer', 'transfer_in', 'transfer_out']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function find($id)
    {
        return $this->model->with(['product', 'warehouse'])->find($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $stockMutation = $this->model->find($id);
        if ($stockMutation) {
            $stockMutation->update($data);
            return $stockMutation;
        }
        return null;
    }

    public function delete($id)
    {
        return $this->model->destroy($id);
    }
}