import { apiFetch, apiFetchAll, API_BASE_URL } from './api.js';
import { Dialog, toast } from './dialog.js';
import './master-data.js';
import './payables.js';
import './purchase-create.js';
import './purchase-returns.js';
import './exports.js';
import { saleTotals, showReceipt } from './sales.js';
import { today } from './deliveries.js';
import { priceCart } from './wholesale.js';
import './stock-opname.js';
import './account.js';
import './sidebar.js';
import { initPagers } from './table-pager.js';
import { initProductImage, resetProductImage, saveProductImage } from './product-image.js';
import { showLoading, clearLoading, showEmpty, showFetchError, failPendingLoading } from './ui-states.js';

// State management - will be populated from API
let state = {
  products: [],
  categories: [],
  brands: [],
  units: [],
  warehouses: [],
  productStocks: [],
  stockMutations: [],
  customers: [],
  suppliers: [],
  purchases: [],
  purchaseItems: [],
  sales: [],
  saleItems: [],
  cashTransactions: []
};

// Initialize the application
document.addEventListener('DOMContentLoaded', () => {
  // Initialize Lucide icons
  lucide.createIcons();

  // Bypass dashboard loading if we are on the login page to prevent infinite 401 loops
  if (window.location.pathname.endsWith('/login')) {
    return;
  }

  // Dipasang sebelum data dimuat agar baris langsung terbagi per halaman.
  initPagers();
  initProductImage();

  // Load initial data
  loadDashboardData();

  // Set up event listeners for form submissions if needed
  setupFormListeners();
});

// Pilihan pelanggan bawaan di POS (tidak berasal dari database).
const GENERAL_CUSTOMER_INDEX = -1;
const GENERAL_CUSTOMER_LABEL = 'Pelanggan Umum (Retail)';

// Load all initial data for the dashboard
// Wadah yang menampilkan skeleton selama data dimuat (dilewati bila tidak ada di halaman).
const LOADING_TARGETS = [
  'master-produk-table-body', 'realtime-stock-table-body', 'transfer-stock-table-body',
  'incoming-stock-table-body', 'outgoing-stock-table-body', 'kartu-stok-table-body',
  'customer-table-body', 'supplier-table-body', 'po-table-body',
  'dash-min-stock-table-body', 'keu-kas-table-body', 'pos-catalog-grid'
];

async function loadDashboardData() {
  LOADING_TARGETS.forEach(id => showLoading(id));
  try {
    // Load all data in parallel using apiFetch
    // Pakai allSettled: user dengan permission terbatas boleh mendapat 403 pada
    // sebagian endpoint, dan halaman tetap harus tampil dengan data yang boleh dilihat.
    const endpoints = ['/products?per_page=1000', '/categories?per_page=100', '/brands?per_page=100', '/units?per_page=100',
                       '/warehouses?per_page=100', '/product-stocks?per_page=1000', '/stock-mutations',
                       '/customers?per_page=100', '/suppliers?per_page=100'];
    const results = await Promise.allSettled(endpoints.map(e => apiFetch(e)));
    const failed = results.filter(r => r.status === 'rejected' && r.reason?.status !== 403);
    if (failed.length > 0) {
      throw failed[0].reason;
    }
    const [products, categories, brands, units,
           warehouses, productStocks, stockMutations,
           customers, suppliers] = results.map(r => r.status === 'fulfilled' ? r.value : []);

    // Populate state
    state.products = products;
    state.categories = categories;
    state.brands = brands;
    state.units = units;
    state.warehouses = warehouses;
    state.productStocks = productStocks;
    state.stockMutations = stockMutations;
    state.customers = customers;
    state.suppliers = suppliers;

    // Render all components
    renderAllComponents();
    await hydrateProductForm();

  } catch (error) {
    console.error('Error loading dashboard data:', error);
    failPendingLoading(error?.message);
    toast.error('Gagal memuat data dari server.');
  }
}

// Render all components based on current state
function renderAllComponents() {
  renderProducts();
  renderStockTable();
  renderTransfers();
  renderIncomingStock();
  renderOutgoingStock();
  renderKartuStok();
  renderCustomers();
  renderSuppliers();
  renderPembelian();
  renderKeuanganKas();
  renderDashboard();
  renderPOSCatalog();
  populateSelects();
}

const escHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

// Product Management Functions
const MUTATION_LABELS = {
  adjustment: 'Penyesuaian', purchase: 'Pembelian', purchase_return: 'Retur pembelian',
  sale: 'Penjualan', sale_cancel: 'Pembatalan penjualan', stock_opname: 'Stock opname',
  transfer: 'Permohonan transfer', transfer_in: 'Transfer masuk', transfer_out: 'Transfer keluar',
};
const mutationLabel = (type) => escHtml(MUTATION_LABELS[type] ?? type ?? '-');

async function renderProducts() {
  try {
    state.products = await apiFetch('/products?per_page=1000');

    let table = document.getElementById('master-produk-table-body');
    if (!table) return;

    clearLoading(table);
    if (!state.products.length) {
      document.getElementById('master-prod-total-count').innerText = 0;
      showEmpty(table, { icon: 'package', title: 'Belum ada produk', text: 'Produk yang Anda tambahkan akan tampil di sini.' });
      return;
    }
    const canEdit = window.userPermissions?.includes('products.edit') ?? false;
    state.products.forEach(p => {
      const productStocks = state.productStocks.filter(ps => ps.product_id === p.id);
      const totalStock = productStocks.reduce((sum, ps) => sum + parseInt(ps.quantity || 0), 0);
      table.innerHTML += `
        <tr>
          <td class="py-4 px-6 font-bold flex items-center gap-3">
            <img src="${escHtml(p.image_path || '')}" alt="" onerror="this.style.display='none'" class="w-10 h-10 shrink-0 object-contain rounded-lg border border-cream-dark bg-white">
            <div>
              <p class="text-sm font-bold text-zinc-900">${escHtml(p.name)}</p>
              <p class="text-[10px] text-zinc-400">Brand: ${escHtml(p.brand?.name || '-')}</p>
            </div>
          </td>
          <td class="py-4 px-6 text-zinc-600 font-mono">${escHtml(p.sku)}<p class="text-[10px] text-zinc-400">${escHtml(p.barcode || '-')}</p></td>
          <td class="py-4 px-6"><span class="px-2 py-0.5 bg-cream-dark text-zinc-700 rounded-full font-semibold text-[10px]">${escHtml(p.category?.name || '-')}</span></td>
          <td class="py-4 px-6 text-zinc-600">${escHtml(p.volume ?? '-')} / <span class="font-bold">${escHtml(p.unit || '-')}</span></td>
          <td class="py-4 px-6 font-semibold">Rp ${Number(p.purchase_price || 0).toLocaleString('id-ID')}</td>
          <td class="py-4 px-6 font-bold text-zinc-900">
            Rp ${Number(p.retail_price || 0).toLocaleString('id-ID')}
            <p class="text-[10px] text-zinc-400 font-medium">Grosir: Rp ${Number(p.wholesale_price || 0).toLocaleString('id-ID')}</p>
          </td>
          <td class="py-4 px-6">
            <span class="px-2 py-0.5 ${p.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-zinc-200 text-zinc-600'} rounded-full font-bold text-[10px]">${p.status === 'active' ? 'Aktif' : 'Tidak Aktif'}</span>
          </td>
          <td class="py-4 px-6 text-right whitespace-nowrap">
            ${canEdit ? `<a href="/master/produk/${p.id}/edit" class="text-primary-dark hover:underline font-bold mr-3">Edit</a>` : ''}
            <button onclick="deleteProduct(${p.id})" class="text-red-500 hover:text-red-700 font-bold">Hapus</button>
          </td>
        </tr>
      `;
    });

    document.getElementById('master-prod-total-count').innerText = state.products.length;
  } catch (error) {
    console.error('Error rendering products:', error);
    showFetchError('master-produk-table-body', error);
  }
}

async function renderStockTable() {
  try {
    state.productStocks = await apiFetch('/product-stocks?per_page=1000');

    const table = document.getElementById('realtime-stock-table-body');
    if (!table) return;

    clearLoading(table);
    if (!state.productStocks.length) {
      showEmpty(table, { icon: 'boxes', title: 'Belum ada data stok', text: 'Stok per gudang akan tampil setelah ada barang masuk.' });
      return;
    }
    state.productStocks.forEach(ps => {
      const product = state.products.find(p => p.id === ps.product_id) || { name: '-', sku: '-' };
      const warehouse = state.warehouses.find(w => w.id === ps.warehouse_id) || { name: '-' };
      const productCategory = product.category?.name || '';
      const safetyLimit = productCategory === 'Galon' ? 10 : 30;
      const reorderPoint = Math.round(safetyLimit * 1.5);
      const unitName = product.unit || '';
      const sku = String(product.sku || '').replace(/'/g, "\\'");
      const warehouseName = String(warehouse.name || '').replace(/'/g, "\\'");

      let shortage;
      if (ps.quantity <= safetyLimit) {
        shortage = '<span class="text-red-600 font-bold">Stok Kritis</span>';
      } else if (ps.quantity <= reorderPoint) {
        shortage = '<span class="text-yellow-600 font-semibold">Butuh Reorder</span>';
      } else {
        shortage = '<span class="text-green-600">Cukup</span>';
      }

      table.innerHTML += `
        <tr class="hover:bg-cream/10">
          <td class="py-3 px-4 font-bold text-zinc-900">${escHtml(product.name)}<p class="text-[10px] text-zinc-400">${escHtml(product.sku)}</p></td>
          <td class="py-3 px-4 text-zinc-600">${escHtml(warehouse.name)}</td>
          <td class="py-3 px-4 font-black">${ps.quantity} ${escHtml(unitName)}</td>
          <td class="py-3 px-4 text-zinc-500">${safetyLimit} ${escHtml(unitName)}</td>
          <td class="py-3 px-4 text-zinc-500">${reorderPoint} ${escHtml(unitName)}</td>
          <td class="py-3 px-4">${shortage}</td>
          <td class="py-3 px-4 text-right">
            <button onclick="adjustStock(${ps.product_id}, ${ps.warehouse_id}, '${sku}', '${warehouseName}', ${ps.quantity})" class="text-primary-dark hover:underline font-bold">Adjust</button>
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering stock table:', error);
    showFetchError('realtime-stock-table-body', error);
  }
}

// Stock Mutation Functions
async function renderTransfers() {
  try {
    const transfers = await apiFetch('/stock-mutations?type=transfer');

    let table = document.getElementById('transfer-stock-table-body');
    if (!table) return;

    clearLoading(table);
    if (!transfers.length) {
      showEmpty(table, { icon: 'repeat', title: 'Belum ada transfer gudang', text: 'Permohonan transfer antar gudang akan tampil di sini.' });
      return;
    }
    transfers.forEach(tf => {
      const product = state.products.find(p => p.id === tf.product_id) || { name: '-' };
      const fromWarehouse = state.warehouses.find(w => w.id === tf.from_warehouse_id) || { name: '-' };
      const toWarehouse = state.warehouses.find(w => w.id === tf.to_warehouse_id) || { name: '-' };

      const statusBadge = tf.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                         (tf.status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-gray-100');

      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">${tf.id}</td>
          <td class="py-3 px-4">${fromWarehouse.name}</td>
          <td class="py-3 px-4">${toWarehouse.name}</td>
          <td class="py-3 px-4 font-semibold">${product.name} (x${tf.quantity})</td>
          <td class="py-3 px-4 text-zinc-500">${tf.created_at?.split('T')[0] || '-'}</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${statusBadge}">${tf.status}</span></td>
          <td class="py-3 px-4 text-right">
            ${tf.status === 'pending' ? `<button onclick="approveTransfer(${tf.id})" class="bg-primary px-3 py-1 rounded font-bold text-[10px] text-zinc-900">Approve</button>` : '<span class="text-zinc-400">Selesai</span>'}
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering transfers:', error);
    showFetchError('transfer-stock-table-body', error);
  }
}

async function renderIncomingStock() {
  try {
    const incoming = await apiFetch('/stock-mutations?type=incoming');

    let table = document.getElementById('incoming-stock-table-body');
    if (!table) return;

    clearLoading(table);
    if (!incoming.length) {
      showEmpty(table, { icon: 'package-plus', title: 'Belum ada barang masuk', text: 'Penerimaan barang akan tercatat di sini.' });
      return;
    }
    incoming.forEach(item => {
      const product = state.products.find(p => p.id === item.product_id) || { name: '-' };
      const warehouse = state.warehouses.find(w => w.id === item.warehouse_id) || { name: '-' };

      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">IN-${item.id.toString().padStart(4, '0')}</td>
          <td class="py-3 px-4">${item.created_at?.split('T')[0] || '-'}</td>
          <td class="py-3 px-4">${warehouse.name}</td>
          <td class="py-3 px-4">${mutationLabel(item.reference_type)}</td>
          <td class="py-3 px-4">${product.name} (${item.quantity} ${escHtml(product.unit || '')})</td>
          <td class="py-3 px-4 text-right"><span class="px-2 py-0.5 bg-green-100 text-green-700 rounded-full font-bold text-[10px]">Diterima</span></td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering incoming stock:', error);
    showFetchError('incoming-stock-table-body', error);
  }
}

async function renderOutgoingStock() {
  try {
    const outgoing = await apiFetch('/stock-mutations?type=outgoing');

    let table = document.getElementById('outgoing-stock-table-body');
    if (!table) return;

    clearLoading(table);
    if (!outgoing.length) {
      showEmpty(table, { icon: 'package-minus', title: 'Belum ada barang keluar', text: 'Pengeluaran barang akan tercatat di sini.' });
      return;
    }
    outgoing.forEach(item => {
      const product = state.products.find(p => p.id === item.product_id) || { name: '-' };
      const warehouse = state.warehouses.find(w => w.id === item.warehouse_id) || { name: '-' };

      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">OUT-${item.id.toString().padStart(4, '0')}</td>
          <td class="py-3 px-4">${item.created_at?.split('T')[0] || '-'}</td>
          <td class="py-3 px-4">${warehouse.name}</td>
          <td class="py-3 px-4">${mutationLabel(item.reference_type)}</td>
          <td class="py-3 px-4">${product.name} (${Math.abs(item.quantity)} ${escHtml(product.unit || '')})</td>
          <td class="py-3 px-4 text-right"><span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full font-bold text-[10px]">Dikirim</span></td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering outgoing stock:', error);
    showFetchError('outgoing-stock-table-body', error);
  }
}

// Saldo berjalan per produk dan gudang, terbaru di atas. Saldo awal dihitung dari stok aktual
// supaya baris terakhir selalu sama dengan halaman stok. Permohonan 'transfer' dilewati
// karena belum menggerakkan stok.
function withRunningBalance(mutations) {
  const key = (row) => `${row.product_id}-${row.warehouse_id}`;
  const moves = mutations
    .filter(m => m.reference_type !== 'transfer')
    .sort((a, b) => new Date(a.created_at) - new Date(b.created_at) || a.id - b.id);

  const balance = {};
  state.productStocks.forEach(ps => { balance[key(ps)] = Number(ps.quantity) || 0; });
  const recorded = {};
  moves.forEach(m => { recorded[key(m)] = (recorded[key(m)] || 0) + m.quantity; });
  Object.keys(recorded).forEach(k => { balance[k] = k in balance ? balance[k] - recorded[k] : 0; });

  return moves.map(m => {
    balance[key(m)] += m.quantity;
    return { ...m, balance: balance[key(m)] };
  }).reverse();
}

async function renderKartuStok() {
  try {
    const mutations = await apiFetch('/stock-mutations');

    let table = document.getElementById('kartu-stok-table-body');
    if (!table) return;

    clearLoading(table);
    const sortedMutations = withRunningBalance(mutations);
    if (!sortedMutations.length) {
      showEmpty(table, { icon: 'file-text', title: 'Belum ada mutasi stok', text: 'Riwayat pergerakan stok akan tampil di sini.' });
      return;
    }
    sortedMutations.forEach(m => {
      const product = state.products.find(p => p.id === m.product_id) || { name: '-', sku: '' };
      const warehouse = state.warehouses.find(w => w.id === m.warehouse_id) || { name: '-' };

      const qtyIn = Math.max(m.quantity, 0);
      const qtyOut = Math.max(-m.quantity, 0);

      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 text-zinc-500">${m.created_at?.substring(0, 16).replace('T', ' ') || '-'}</td>
          <td class="py-3 px-4">${warehouse.name}</td>
          <td class="py-3 px-4 font-bold">${product.name} (${product.sku})</td>
          <td class="py-3 px-4">${mutationLabel(m.reference_type)}</td>
          <td class="py-3 px-4 text-center">${qtyIn > 0 ? qtyIn : '-'}</td>
          <td class="py-3 px-4 text-center">${qtyOut > 0 ? qtyOut : '-'}</td>
          <td class="py-3 px-4 text-right font-bold">${m.balance}</td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering kartu stok:', error);
    showFetchError('kartu-stok-table-body', error);
  }
}

// Customer Management Functions
async function renderCustomers() {
  try {
    const customers = await apiFetchAll('/customers');
    state.customers = customers;

    let table = document.getElementById('customer-table-body');
    if (!table) return;

    clearLoading(table);
    if (!state.customers.length) {
      showEmpty(table, { icon: 'users', title: 'Belum ada pelanggan', text: 'Pelanggan yang Anda tambahkan akan tampil di sini.' });
      return;
    }
    state.customers.forEach(c => {
      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-bold">${c.name}</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded font-semibold text-[10px]">${c.type}</span></td>
          <td class="py-3 px-4 font-mono">${c.phone || '-'}</td>
          <td class="py-3 px-4 text-zinc-500">${c.address || '-'}</td>
          <td class="py-3 px-4 font-semibold">Rp ${Number(c.credit_limit || 0).toLocaleString('id-ID')}</td>
          <td class="py-3 px-4 font-bold ${(c.credit_limit || 0) > 0 ? 'text-red-500' : 'text-green-600'}">Rp 0</td>
          <td class="py-3 px-4 text-right">
            <button type="button" onclick="Dialog.show({ title: 'Riwayat Belanja', html: '<p class=&quot;text-sm text-zinc-600&quot;>Riwayat pembelian customer ini akan ditarik dari database di backend.</p>' })" class="text-primary-dark hover:underline font-bold text-xs">Riwayat</button>
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering customers:', error);
    showFetchError('customer-table-body', error);
  }
}

// Supplier Management Functions
async function renderSuppliers() {
  try {
    const suppliers = await apiFetchAll('/suppliers');
    state.suppliers = suppliers;

    let table = document.getElementById('supplier-table-body');
    if (!table) return;

    clearLoading(table);
    if (!state.suppliers.length) {
      showEmpty(table, { icon: 'truck', title: 'Belum ada supplier', text: 'Supplier yang Anda tambahkan akan tampil di sini.' });
      return;
    }
    state.suppliers.forEach(s => {
      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-bold">${escHtml(s.name)}</td>
          <td class="py-3 px-4 font-semibold text-zinc-600">${escHtml(s.code || '-')}</td>
          <td class="py-3 px-4 font-mono">${escHtml(s.phone || '-')}</td>
          <td class="py-3 px-4 text-zinc-500">${escHtml(s.address || '-')}</td>
          <td class="py-3 px-4 text-zinc-500">${escHtml(s.email || '-')}</td>
          <td class="py-3 px-4 text-zinc-500">${escHtml(s.notes || '-')}</td>
          <td class="py-3 px-4 text-right">
            <button type="button" onclick="Dialog.show({ title: 'Riwayat Transaksi', html: '<p class=&quot;text-sm text-zinc-600&quot;>Menampilkan invoice pembelian dari supplier.</p>' })" class="text-primary-dark hover:underline font-bold text-xs">Transaksi</button>
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering suppliers:', error);
    showFetchError('supplier-table-body', error);
  }
}

// Purchase Management Functions
async function renderPembelian() {
  try {
    let table = document.getElementById('po-table-body');
    if (!table) return;

    const purchases = await apiFetchAll('/purchases');

    clearLoading(table);
    if (!purchases.length) {
      showEmpty(table, { icon: 'shopping-bag', title: 'Belum ada pembelian', text: 'Purchase order akan tampil di sini.' });
      return;
    }
    purchases.forEach(p => {
      const statusBadge = p.status === 'completed' ? 'bg-green-100 text-green-800' :
                         (p.status === 'pending' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100');

      table.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">${p.invoice_number}</td>
          <td class="py-3 px-3 px-4 font-semibold">${p.supplier?.name || '-'}</td>
          <td class="py-3 px-4 text-zinc-500">${p.purchase_date?.split('T')[0] || '-'}</td>
          <td class="py-3 px-4 text-zinc-600">${p.items?.length > 0 ? p.items.map(i => `${i.product?.name} (${i.qty})`).join(', ') : '-'}</td>
          <td class="py-3 px-4 font-extrabold">Rp ${Number(p.total || 0).toLocaleString('id-ID')}</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 text-[10px] font-bold rounded-full ${statusBadge}">${p.status}</span></td>
          <td class="py-3 px-4 text-right">
            ${p.status === 'pending' ? `<button onclick="receivePurchase(${p.id})" class="bg-primary text-[10px] font-bold px-3 py-1 rounded">Terima Barang</button>` : `<span class="text-zinc-400">${p.status === 'completed' ? 'Diterima' : 'Dibatalkan'}</span>`}
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering purchases:', error);
    showFetchError('po-table-body', error);
  }
}

// Terima barang lewat API: status menjadi completed dan stok gudang tujuan bertambah.
window.receivePurchase = async function (id) {
  const confirmed = await Dialog.confirm({
    title: 'Terima barang?',
    text: 'Stok gudang tujuan akan bertambah dan pembelian tidak bisa dibatalkan setelahnya.',
    cancelLabel: 'Tidak, kembali',
    confirmLabel: 'Ya, Terima!',
  });
  if (!confirmed) return;
  try {
    await apiFetch(`/purchases/${id}/receive`, { method: 'POST' });
    await renderPembelian();
    toast.success('Stok bertambah dan hutang supplier tercatat.', 'Barang diterima');
  } catch (error) {
    toast.error(error.message, 'Gagal menerima barang');
  }
};

// Financial Functions
async function renderKeuanganKas() {
  const table = document.getElementById('keu-kas-table-body');
  if (!table) return;

  try {
    const transactions = await apiFetch('/cash-transactions');
    state.cashTransactions = Array.isArray(transactions) ? transactions : [];
    clearLoading(table);
    if (!state.cashTransactions.length) {
      showEmpty(table, { icon: 'wallet', title: 'Belum ada transaksi kas', text: 'Belum ada data transaksi kas dari server.' });
      return;
    }
    table.innerHTML = state.cashTransactions.map(j => {
      const isIn = j.type === 'income' || j.type === 'Masuk';
      const badgeClass = isIn ? 'text-green-600 bg-green-50' : 'text-red-500 bg-red-50';
      return `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">${escHtml(j.reference || j.id)}</td>
          <td class="py-3 px-4 text-zinc-500">${escHtml((j.date || j.transaction_date || '-').toString().slice(0, 10))}</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 rounded font-bold text-[10px] ${badgeClass}">${isIn ? 'Masuk' : 'Keluar'}</span></td>
          <td class="py-3 px-4 font-semibold">${escHtml(j.category || '-')}</td>
          <td class="py-3 px-4 text-zinc-600">${escHtml(j.description || '-')}</td>
          <td class="py-3 px-4 text-right font-black ${isIn ? 'text-green-600' : 'text-red-500'}">Rp ${Number(j.amount || 0).toLocaleString('id-ID')}</td>
        </tr>`;
    }).join('');
  } catch (error) {
    console.error('Error rendering kas:', error);
    showFetchError('keu-kas-table-body', error);
  }
}

// Dashboard Functions
async function renderDashboard() {
  try {
    // Get low stock products
    const lowStockProducts = [];

    // Sumber data: stok per produk per gudang (API produk tidak mengirim field stock).
    // Ambang batas sama dengan tabel stok real-time.
    state.productStocks.forEach(ps => {
      const product = state.products.find(p => p.id === ps.product_id);
      if (!product) return;

      const quantity = parseInt(ps.quantity || 0);
      const warehouse = state.warehouses.find(w => w.id === ps.warehouse_id) || { name: '-' };
      const safetyLimit = product.category?.name === 'Galon' ? 10 : 30;
      const reorderPoint = Math.round(safetyLimit * 1.5);

      if (quantity <= reorderPoint) {
        lowStockProducts.push({
          name: product.name,
          sku: product.sku,
          warehouse: warehouse.name,
          qty: quantity,
          safety: safetyLimit,
          rop: reorderPoint,
          status: quantity <= safetyLimit ? 'KRITIS' : 'Reorder Point'
        });
      }
    });

    const alertCountEl = document.getElementById('dash-min-stock-alert');
    if (alertCountEl) {
      alertCountEl.innerText = `${lowStockProducts.length} SKU`;
    }

    const debtEl = document.getElementById('dash-debts');
    const debtSubEl = document.getElementById('dash-debts-sub');
    if (debtEl) {
      apiFetch('/payables/summary').then(summary => {
        const total = Number(summary?.totals?.total_outstanding ?? 0);
        const overdue = Number(summary?.totals?.overdue_outstanding ?? 0);
        debtEl.innerText = 'Rp ' + total.toLocaleString('id-ID');
        if (debtSubEl) {
          debtSubEl.innerText = overdue > 0
            ? `Terlambat: Rp ${overdue.toLocaleString('id-ID')}`
            : 'Tidak ada hutang terlambat';
        }
      }).catch(() => {
        debtEl.innerText = '-';
        if (debtSubEl) debtSubEl.innerText = 'Gagal memuat ringkasan hutang';
      });
    }

    let tableBody = document.getElementById('dash-min-stock-table-body');
    if (!tableBody) return;

    clearLoading(tableBody);
    if (!lowStockProducts.length) {
      showEmpty(tableBody, { icon: 'check-circle', title: 'Semua stok aman', text: 'Tidak ada produk di bawah batas reorder.' });
      return;
    }
    lowStockProducts.forEach(item => {
      const badgeClass = item.status === 'KRITIS' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800';
      tableBody.innerHTML += `
        <tr>
          <td class="py-3 px-4 font-bold">${escHtml(item.name)}<p class="text-[10px] text-zinc-400 font-medium">${escHtml(item.sku)}</p></td>
          <td class="py-3 px-4 text-zinc-500">${escHtml(item.warehouse)}</td>
          <td class="py-3 px-4 font-extrabold text-sm">${item.qty} Pcs</td>
          <td class="py-3 px-4 text-zinc-500">${item.safety} Pcs</td>
          <td class="py-3 px-4 text-zinc-500">${item.rop} Pcs</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${badgeClass}">${item.status}</span></td>
          <td class="py-3 px-4 text-right">
            <a href="/pembelian/po" class="bg-primary hover:bg-primary-dark font-bold text-[10px] px-2 py-1 rounded inline-block">Buat PO</a>
          </td>
        </tr>
      `;
    });
  } catch (error) {
    console.error('Error rendering dashboard:', error);
    showFetchError('dash-min-stock-table-body', error);
  }
}

// POS Functions
function renderPOSCatalog() {
  try {
    let grid = document.getElementById('pos-catalog-grid');
    if (!grid) return;

    clearLoading(grid);
    renderPOSCategories();
    const activeProducts = state.products.filter(p => p.status === 'active');
    if (!activeProducts.length) {
      showEmpty(grid, { icon: 'package-open', title: 'Belum ada produk aktif', text: 'Tambahkan atau aktifkan produk agar muncul di kasir.' });
      return;
    }
    activeProducts.forEach(p => {
      const totalStock = posStock(p.id);
      let iconName = 'package';
      if (p.category?.name?.toLowerCase() === 'galon') iconName = 'droplet';
      else if (p.category?.name?.toLowerCase().startsWith('botol')) iconName = 'glass-water';
      else if (p.category?.name?.toLowerCase().startsWith('gelas')) iconName = 'cup-soda';

      grid.innerHTML += `
        <div data-product-id="${p.id}" onclick="addToPOSCart(${p.id})" class="bg-white border border-cream-dark p-3 rounded-2xl cursor-pointer hover:shadow-md hover:scale-[1.02] active:scale-95 transition-all flex flex-col justify-between h-full">
          <div class="w-full aspect-square bg-white border border-cream-dark/30 rounded-xl mb-2 relative overflow-hidden flex items-center justify-center shrink-0">
            <img src="${escHtml(p.image_path || '')}" alt="" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex');" class="w-full h-full object-contain p-2">
            <div class="hidden absolute inset-0 bg-primary-light/30 flex flex-col items-center justify-center text-primary-dark/80">
              <i data-lucide="${iconName}" class="w-8 h-8 fill-primary/10"></i>
            </div>
          </div>
          <div class="flex-1 flex flex-col justify-between min-h-0">
            <div class="space-y-0.5">
              <span class="text-[9px] uppercase font-bold text-zinc-400 block">${escHtml(p.category?.name || '')}</span>
              <h4 class="font-bold text-xs leading-tight text-zinc-950 truncate" title="${escHtml(p.name)}">${escHtml(p.name)}</h4>
            </div>
            <div class="flex items-end justify-between mt-2 pt-2 border-t border-cream-dark/50">
              <span class="font-black text-sm text-zinc-900">Rp ${Number(p.retail_price || 0).toLocaleString('id-ID')}</span>
              <span class="text-[10px] font-bold ${totalStock <= 15 ? 'text-red-500 bg-red-50 px-1.5 py-0.5 rounded' : 'text-zinc-500'}">${totalStock > 0 ? `Stok: ${totalStock}` : 'Habis'}</span>
            </div>
          </div>
        </div>
      `;
    });
    filterPOSCatalog();
    lucide.createIcons();
  } catch (error) {
    console.error('Error rendering POS catalog:', error);
    showFetchError('pos-catalog-grid', error);
  }
}

// Keranjang kasir. Disimpan di browser sampai dibayar.
let posCart = [];
let activePaymentMethod = 'Tunai';
const PAYMENT_CODES = { Tunai: 'cash', QRIS: 'qris', Transfer: 'transfer' };

// Skrip halaman kasir (hold bill) berada di luar modul ini dan perlu membaca serta mengganti keranjang.
Object.defineProperty(window, 'posCart', { get: () => posCart, set: (cart) => { posCart = cart; } });

/** Stok yang bisa dijual kasir: hanya gudang toko, bukan gabungan semua gudang. */
function posStock(productId) {
  const code = document.getElementById('pos-catalog-grid')?.dataset.warehouseCode;
  const warehouse = state.warehouses.find(w => w.code === code);
  if (!warehouse) return 0;
  return state.productStocks
    .filter(ps => ps.product_id === productId && ps.warehouse_id === warehouse.id)
    .reduce((sum, ps) => sum + parseInt(ps.quantity || 0, 10), 0);
}

/** Harga tiap baris keranjang. Aturan grosir dikirim bersama halaman kasir. */
function posPricing() {
  const rule = document.getElementById('pos-catalog-grid')?.dataset.wholesale;
  return priceCart(posCart, rule ? JSON.parse(rule) : null);
}

function posTotals() {
  const { lines } = posPricing();
  return saleTotals(
    posCart.map((item, i) => ({ price: lines[i].price, qty: item.qty })),
    document.getElementById('pos-discount-input')?.value,
  );
}

function hasStockFor(product, qty) {
  const stock = posStock(product.id);
  if (qty <= stock) return true;
  toast.warning(stock > 0 ? `Stok ${product.name} di toko tinggal ${stock}.` : `Stok ${product.name} di toko habis.`, 'Stok Tidak Cukup');
  return false;
}

function addToPOSCart(prodId) {
  const product = state.products.find(p => p.id === prodId);
  if (!product) return;
  const existing = posCart.find(item => item.product.id === prodId);
  if (!hasStockFor(product, (existing?.qty ?? 0) + 1)) return;

  if (existing) {
    existing.qty += 1;
  } else {
    posCart.push({ product, qty: 1 });
  }
  recalculatePOSCartTotal();
  renderPOSCart();
}

function changeCartQty(index, amt) {
  const item = posCart[index];
  if (amt > 0 && !hasStockFor(item.product, item.qty + amt)) return;
  item.qty += amt;
  if (item.qty <= 0) posCart.splice(index, 1);
  recalculatePOSCartTotal();
  renderPOSCart();
}

function recalculatePOSCartTotal() {
  const totals = posTotals();
  const show = (id, text) => {
    const node = document.getElementById(id);
    if (node) node.innerText = text;
  };
  const rp = (n) => 'Rp ' + n.toLocaleString('id-ID');
  show('pos-cart-subtotal', rp(totals.subtotal));
  show('pos-cart-discount-value', '- ' + rp(totals.discount));
  show('pos-cart-total-display', rp(totals.total));
  show('payment-modal-total', rp(totals.total));
}

function renderPOSCart() {
  const container = document.getElementById('pos-cart-items');
  if (!container) return;

  if (posCart.length === 0) {
    container.innerHTML = `
      <div class="h-full flex flex-col items-center justify-center text-zinc-400 py-12">
        <i data-lucide="shopping-cart" class="w-8 h-8 mb-2 opacity-50"></i>
        <p class="text-xs">Keranjang Belanja Kosong</p>
      </div>
    `;
    lucide.createIcons();
    return;
  }

  const { lines, hints } = posPricing();
  container.innerHTML = posCart.map((item, idx) => `
      <div class="bg-white border border-cream-dark p-3 rounded-xl flex items-center justify-between shadow-sm">
        <div>
          <h5 class="font-bold text-xs">${escHtml(item.product.name)}</h5>
          <p class="text-[10px] text-zinc-500">${lines[idx].wholesale ? `<s>Rp ${Number(item.product.retail_price).toLocaleString('id-ID')}</s> ` : ''}Rp ${lines[idx].price.toLocaleString('id-ID')} / ${escHtml(item.product.unit || '')}${lines[idx].wholesale ? ' <span class="px-1.5 py-0.5 rounded bg-green-100 text-green-700 font-bold">Grosir</span>' : ''}</p>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" aria-label="Kurangi" onclick="changeCartQty(${idx}, -1)" class="w-6 h-6 bg-cream hover:bg-cream-dark text-zinc-800 rounded flex items-center justify-center font-bold text-xs">-</button>
          <span class="text-xs font-bold w-6 text-center">${item.qty}</span>
          <button type="button" aria-label="Tambah" onclick="changeCartQty(${idx}, 1)" class="w-6 h-6 bg-cream hover:bg-cream-dark text-zinc-800 rounded flex items-center justify-center font-bold text-xs">+</button>
        </div>
      </div>
    `).join('') + hints.map(text => `<p role="status" class="text-xs font-semibold text-green-800 bg-green-50 rounded-xl px-3 py-2">${escHtml(text)}</p>`).join('');
}

function clearPOSCart() {
  posCart = [];
  resetDelivery(); // alamat tidak boleh terbawa ke pelanggan berikutnya
  recalculatePOSCartTotal();
  renderPOSCart();
}

// Form Handler Functions
function setupFormListeners() {
  // #new-product-form sudah terhubung via onsubmit="saveProduct(event)".
}

function clearProductFormErrors(form) {
  const summary = document.getElementById('new-product-error');
  if (summary) {
    summary.textContent = '';
    summary.classList.add('hidden');
  }
  form?.querySelectorAll('[data-error-for]').forEach((p) => {
    p.textContent = '';
    p.classList.add('hidden');
  });
  form?.querySelectorAll('.field-input').forEach((input) => {
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-invalid');
    const baseDesc = input.getAttribute('data-base-describedby');
    if (baseDesc) {
      input.setAttribute('aria-describedby', baseDesc);
    } else {
      input.removeAttribute('aria-describedby');
    }
    input.classList.remove('field-invalid');
  });
}

function showProductFormErrors(form, error) {
  const summary = document.getElementById('new-product-error');
  if (summary) {
    summary.textContent = error?.message || 'Gagal menyimpan produk.';
    summary.classList.remove('hidden');
  }
  let firstInvalid = null;
  Object.entries(error?.errors || {}).forEach(([field, messages]) => {
    const msg = Array.isArray(messages) ? messages[0] : String(messages);
    const p = form?.querySelector(`[data-error-for="${field}"]`);
    if (p) {
      p.textContent = msg;
      p.classList.remove('hidden');
      if (!p.id) p.id = `new-prod-${field}-error`;
    }
    const input = form?.querySelector(`[name="${field}"]`);
    if (input) {
      input.setAttribute('aria-invalid', 'true');
      input.classList.add('field-invalid');
      const described = [input.getAttribute('data-base-describedby'), p?.id].filter(Boolean).join(' ');
      if (described) input.setAttribute('aria-describedby', described);
      if (!firstInvalid) firstInvalid = input;
    }
  });
  firstInvalid?.focus();
}

// Product CRUD Functions
let productFormHydrated = false;

function fillProductForm(form, product) {
  const asNumber = (v) => (v === null || v === undefined ? '' : Number(v)); // "19.00" menjadi 19
  const values = {
    name: product.name,
    sku: product.sku,
    barcode: product.barcode ?? '',
    category_id: product.category?.id ?? '',
    brand_id: product.brand?.id ?? '',
    unit: product.unit,
    volume: asNumber(product.volume),
    minimum_stock: product.minimum_stock ?? 0,
    purchase_price: asNumber(product.purchase_price),
    retail_price: asNumber(product.retail_price),
    wholesale_price: asNumber(product.wholesale_price),
    status: product.status,
  };
  Object.entries(values).forEach(([name, value]) => {
    if (form.elements[name]) form.elements[name].value = value;
  });
}

async function hydrateProductForm() {
  if (productFormHydrated) return;
  const form = document.getElementById('new-product-form');
  if (!form || !document.querySelector('[data-product-form]')) return;
  productFormHydrated = true;

  const editId = form.dataset.editId;
  if (!editId) {
    resetProductImage(null);
    return;
  }

  const submitBtn = document.getElementById('new-product-submit');
  if (submitBtn) submitBtn.disabled = true;
  try {
    const product = await apiFetch(`/products/${editId}`);
    fillProductForm(form, product);
    resetProductImage(product?.image_path);
    if (submitBtn) submitBtn.disabled = false;
  } catch (error) {
    const msg = error?.status === 404
      ? 'Produk tidak ditemukan.'
      : (error?.status === 403 ? 'Anda tidak memiliki izin untuk mengedit produk ini.' : `Gagal memuat data produk: ${error?.message || 'Terjadi kesalahan.'}`);
    showProductFormErrors(form, new Error(msg));
  }
}

async function saveProduct(e) {
  e.preventDefault();
  const form = e.target;
  clearProductFormErrors(form);

  const formData = new FormData(form);
  const strOrNull = (v) => {
    const t = (v ?? '').toString().trim();
    return t === '' ? null : t;
  };
  const numOrNull = (v) => {
    const t = (v ?? '').toString().trim();
    if (t === '') return null;
    const n = Number(t);
    return Number.isNaN(n) ? null : n;
  };

  const data = {
    name: strOrNull(formData.get('name')),
    sku: strOrNull(formData.get('sku')),
    barcode: strOrNull(formData.get('barcode')),
    category_id: numOrNull(formData.get('category_id')),
    brand_id: numOrNull(formData.get('brand_id')),
    unit: strOrNull(formData.get('unit')),
    volume: numOrNull(formData.get('volume')),
    purchase_price: numOrNull(formData.get('purchase_price')),
    retail_price: numOrNull(formData.get('retail_price')),
    wholesale_price: numOrNull(formData.get('wholesale_price')),
    minimum_stock: numOrNull(formData.get('minimum_stock')) ?? 0,
    status: strOrNull(formData.get('status')) || 'active',
  };

  const submitBtn = document.getElementById('new-product-submit');
  if (submitBtn) submitBtn.disabled = true;

  try {
    const editId = form.dataset.editId;
    const saved = await apiFetch(editId ? `/products/${editId}` : '/products', {
      method: editId ? 'PUT' : 'POST',
      body: JSON.stringify(data),
    });

    // Produk sudah tersimpan di titik ini, jadi gambar yang gagal tidak membatalkannya.
    let imageError = null;
    try {
      await saveProductImage(saved.id);
    } catch (error) {
      imageError = error;
    }

    const redirectTo = form.dataset.redirect;
    if (redirectTo) {
      if (imageError) {
        toast.flash('error', `Produk tersimpan, tetapi gambarnya gagal: ${imageError.message}`, 'Gambar Gagal Diunggah');
      } else {
        toast.flash('success', editId ? 'Perubahan produk berhasil disimpan.' : 'Produk baru berhasil disimpan.', editId ? 'Produk Diperbarui' : 'Produk Ditambahkan');
      }
      window.location.href = redirectTo;
      return;
    }

    await loadDashboardData();
    if (imageError) {
      toast.error(`Produk tersimpan, tetapi gambarnya gagal: ${imageError.message}`);
    } else {
      toast.success(editId ? 'Perubahan produk berhasil disimpan.' : 'Produk baru berhasil disimpan.');
    }
  } catch (error) {
    console.error('Error saving product:', error);
    showProductFormErrors(form, error);
    if (error?.status !== 422) {
      toast.error(error?.message || 'Gagal menyimpan produk.');
    }
  } finally {
    if (submitBtn) submitBtn.disabled = false;
  }
}

async function deleteProduct(id) {
  const product = state.products.find(p => p.id === id);
  const label = product?.name;
  const confirmed = await Dialog.confirm({
    title: 'Hapus produk?',
    text: label ? `Anda akan menghapus "${label}" secara permanen.` : 'Anda akan menghapus produk ini secara permanen.',
    cancelLabel: 'Tidak, simpan',
    confirmLabel: 'Ya, Hapus!',
    tone: 'danger',
  });
  if (!confirmed) {
    return;
  }

  try {
    await apiFetch(`/products/${id}`, {
      method: 'DELETE'
    });

    await loadDashboardData();
    toast.success('Produk berhasil dihapus.');
  } catch (error) {
    console.error('Error deleting product:', error);
    toast.error(error?.message || 'Gagal menghapus produk.');
  }
}

// Stock Mutation Functions
async function openTransferModal() {
  try {
    // Load products and warehouses for the form via apiFetch
    const [products, warehouses] = await Promise.all([
      apiFetch('/products?per_page=1000'),
      apiFetch('/warehouses?per_page=100')
    ]);

    // Populate form selects
    const productSelect = document.getElementById('tf-product');
    const warehouseSelect = document.getElementById('tf-warehouse');

    if (productSelect) {
      productSelect.innerHTML = '<option value="">Pilih Produk</option>';
      products.forEach(p => {
        productSelect.innerHTML += `<option value="${p.id}">${escHtml(p.name)}</option>`;
      });
    }

    if (warehouseSelect) {
      warehouseSelect.innerHTML = '<option value="">Pilih Gudang</option>';
      warehouses.forEach(w => {
        warehouseSelect.innerHTML += `<option value="${w.id}">${escHtml(w.name)}</option>`;
      });
    }

    // Show modal
    const modal = document.getElementById('transfer-modal');
    if (modal) {
      modal.classList.remove('hidden');
    }
  } catch (error) {
    console.error('Error opening transfer modal:', error);
    toast.error('Gagal membuka modal transfer.');
  }
}

function closeTransferModal() {
  const modal = document.getElementById('transfer-modal');
  if (modal) {
    modal.classList.add('hidden');
  }
}

async function saveTransfer(e) {
  e.preventDefault();

  try {
    const formData = new FormData(e.target);
    const refInput = (formData.get('reference_number') || '').toString().trim();
    const data = {
      product_id: parseInt(formData.get('product_id'), 10),
      warehouse_id: parseInt(formData.get('warehouse_id'), 10),
      quantity: parseInt(formData.get('quantity'), 10),
      reference_type: 'transfer',
      reference_number: refInput || `TF-${Date.now()}`,
      notes: (formData.get('notes') || '').toString().trim() || null
    };

    await apiFetch('/stock-mutations', {
      method: 'POST',
      body: JSON.stringify(data)
    });

    closeTransferModal();
    e.target.reset();
    await loadDashboardData();

    toast.success('Permintaan mutasi / transfer berhasil dibuat.');
  } catch (error) {
    console.error('Error saving transfer:', error);
    const firstErr = error?.errors ? Object.values(error.errors)[0]?.[0] : null;
    toast.error(firstErr || error?.message || 'Gagal membuat permintaan transfer.');
  }
}

async function approveTransfer(id) {
  const confirmed = await Dialog.confirm({
    title: 'Setujui transfer?',
    text: 'Apakah Anda yakin ingin menyetujui transfer gudang ini?',
    cancelLabel: 'Tidak, batalkan',
    confirmLabel: 'Ya, Setujui!',
  });
  if (!confirmed) {
    return;
  }

  try {
    await apiFetch(`/stock-mutations/${id}/approve`, { method: 'POST' });

    await loadDashboardData();
    toast.success('Transfer berhasil disetujui.');
  } catch (error) {
    console.error('Error approving transfer:', error);
    toast.error('Gagal menyetujui transfer.');
  }
}

async function adjustStock(productId, warehouseId, sku, warehouse, currentQty) {
  const result = await Dialog.form({
    title: 'Sesuaikan Stok',
    description: `Masukkan jumlah stok fisik aktual untuk ${sku} di ${warehouse}.`,
    size: 'form',
    submitLabel: 'Simpan',
    values: { quantity: currentQty ?? 0 },
    fields: [
      { name: 'quantity', label: 'Jumlah Stok Fisik', type: 'number', min: 0, step: 1, required: true, placeholder: '0' },
    ],
    onSubmit: async (values) => {
      await apiFetch(`/products/${productId}/stock/${warehouseId}`, {
        method: 'POST',
        body: JSON.stringify({ quantity: parseInt(values.quantity, 10) }),
      });
    },
  });
  if (result) {
    toast.success('Stok berhasil disesuaikan.');
    await renderStockTable();
  }
}

window.adjustStock = adjustStock;

// Pembayaran kasir
function openPaymentModal() {
  if (posCart.length === 0) {
    toast.warning('Silakan pilih produk terlebih dahulu.', 'Keranjang Kosong');
    return;
  }
  recalculatePOSCartTotal();
  document.getElementById('cash-received-input').value = '';
  const dateInput = document.getElementById('delivery-date');
  dateInput.min = today();
  if (!dateInput.value || dateInput.value < today()) dateInput.value = today();
  document.getElementById('payment-modal').classList.remove('hidden');
  selectPaymentMethod('Tunai');
  calculateChange();
}

function closePaymentModal() {
  document.getElementById('payment-modal').classList.add('hidden');
}

function selectPaymentMethod(method) {
  activePaymentMethod = method;
  document.querySelectorAll('.pay-method-btn').forEach(btn => {
    btn.className = "pay-method-btn py-3 border border-cream-dark hover:bg-cream rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all";
  });
  document.getElementById('pay-btn-' + method).className = "pay-method-btn py-3 border border-primary bg-primary-light text-zinc-900 rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all";

  if (method === 'Tunai') {
    document.getElementById('cash-input-group').classList.remove('hidden');
  } else {
    document.getElementById('cash-input-group').classList.add('hidden');
  }
}

function presetCashAmount(amt) {
  // Tanpa nominal berarti uang pas.
  document.getElementById('cash-received-input').value = amt ?? posTotals().total;
  calculateChange();
}

function calculateChange() {
  const received = Number(document.getElementById('cash-received-input').value) || 0;
  const change = received - posTotals().total;
  const display = document.getElementById('cash-change-display');
  display.innerText = (change < 0 ? 'Kurang Rp ' : 'Rp ') + Math.abs(change).toLocaleString('id-ID');
  // Merah bila uang kurang, hijau bila pas atau ada kembalian.
  const enough = change >= 0;
  display.classList.toggle('text-red-600', !enough);
  display.classList.toggle('text-green-700', enough);
  const box = display.parentElement;
  ['bg-red-50/60', 'border-red-100'].forEach(c => box.classList.toggle(c, !enough));
  ['bg-green-50', 'border-green-200'].forEach(c => box.classList.toggle(c, enough));
}

// Kunci transaksi: tetap sama selama isi keranjang sama, sehingga klik ganda atau kirim ulang
// setelah koneksi putus tidak membuat penjualan kedua.
let checkoutKey = { cart: '', ref: '' };
let checkoutBusy = false;

function toggleDelivery() {
  document.getElementById('delivery-fields').hidden = !document.getElementById('delivery-toggle').checked;
}
window.toggleDelivery = toggleDelivery;

function resetDelivery() {
  document.getElementById('delivery-toggle').checked = false;
  document.querySelectorAll('#delivery-fields [data-delivery]').forEach(input => { input.value = ''; });
  toggleDelivery();
}

/** null = diambil sendiri, false = isian belum lengkap (pesan sudah ditampilkan). */
function deliveryInput() {
  if (!document.getElementById('delivery-toggle').checked) return null;
  const inputs = [...document.querySelectorAll('#delivery-fields [data-delivery]')];
  const invalid = inputs.find(input => {
    input.value = input.value.trim();
    return !input.checkValidity();
  });
  if (invalid) {
    toast.error(`Periksa isian ${invalid.dataset.label}.`, 'Data Pengiriman Belum Lengkap');
    invalid.focus();
    return false;
  }
  return Object.fromEntries(inputs.map(input => [input.dataset.delivery, input.value || null]));
}

async function processPOSCheckout() {
  if (checkoutBusy || posCart.length === 0) return;
  const totals = posTotals();
  const method = PAYMENT_CODES[activePaymentMethod];
  const received = Number(document.getElementById('cash-received-input').value) || 0;

  if (method === 'cash' && received < totals.total) {
    toast.error('Pembayaran tunai yang diterima kurang dari total belanja.', 'Uang Kurang');
    return;
  }

  const delivery = deliveryInput();
  if (delivery === false) return;

  const items = posCart.map(item => ({ product_id: item.product.id, qty: item.qty }));
  const cart = JSON.stringify([items, totals.percent]);
  if (checkoutKey.cart !== cart) checkoutKey = { cart, ref: crypto.randomUUID() };

  const button = document.getElementById('payment-submit');
  checkoutBusy = true;
  button.disabled = true;
  try {
    const sale = await apiFetch('/sales', {
      method: 'POST',
      body: JSON.stringify({
        client_ref: checkoutKey.ref,
        items,
        discount_percent: totals.percent,
        payment_method: method,
        cash_received: method === 'cash' ? received : null,
        expected_total: totals.total,
        delivery,
      }),
    });
    checkoutKey = { cart: '', ref: '' };
    closePaymentModal();
    document.getElementById('pos-discount-input').value = 0;
    clearPOSCart();
    showReceipt(sale);
    toast.success(`${sale.invoice_number} tersimpan.`, 'Transaksi Berhasil');
  } catch (error) {
    if (!error.status) {
      toast.error('Koneksi terputus. Tekan Proses lagi, transaksi tidak akan tercatat dua kali.', 'Belum Terkonfirmasi');
      return;
    }
    toast.error(Object.values(error.errors || {})[0]?.[0] || error.message, 'Transaksi Gagal');
  } finally {
    checkoutBusy = false;
    button.disabled = false;
  }
  await refreshPOSStock();
}

/** Stok dimuat ulang tanpa memuat seluruh halaman; kategori dan pencarian kasir tetap. */
async function refreshPOSStock() {
  try {
    state.productStocks = await apiFetch('/product-stocks?per_page=1000');
    const grid = document.getElementById('pos-catalog-grid');
    if (grid) {
      grid.innerHTML = '';
      renderPOSCatalog();
    }
  } catch (error) {
    console.error('Gagal memuat ulang stok:', error);
  }
}

function closeReceiptModal() {
  document.getElementById('receipt-modal').classList.add('hidden');
}

function updateLiveReceiptPreview() {
  let title = document.getElementById('set-receipt-title')?.value || '-';
  let email = document.getElementById('set-receipt-email')?.value || '-';
  let address = document.getElementById('set-receipt-address')?.value || '-';
  let footer = document.getElementById('set-receipt-footer')?.value || '';
  let showLogo = document.getElementById('set-receipt-show-logo').checked;
  let paperSize = document.querySelector('input[name="paper-size"]:checked')?.value || '58mm';

  document.getElementById('preview-rec-title').innerText = title;
  document.getElementById('preview-rec-email').innerText = email;
  document.getElementById('preview-rec-address').innerText = address;
  document.getElementById('preview-rec-footer').innerText = footer;
  document.getElementById('preview-paper-size-badge').innerText = paperSize;
  document.getElementById('preview-logo-icon').style.display = showLogo ? 'block' : 'none';
}

window.saveReceiptSettingsSim = function () {
  toast.info('Endpoint API pengaturan struk belum tersedia di backend.', 'Belum Tersedia');
};

// Set up workspace tab switching (copied from original)
window.switchTab = function(tabId) {
  document.querySelectorAll('#workspace-content [id^="section-"]').forEach(div => div.classList.add('hidden'));

  let targetDiv = document.getElementById('section-' + tabId);
  if (targetDiv) {
    targetDiv.classList.remove('hidden');
  }

  // Remove active classes from navigation items
  document.querySelectorAll('#main-navigation button').forEach(btn => {
    btn.className = btn.className.replace('bg-primary text-zinc-900 shadow-sm border border-primary/20', 'text-zinc-700 hover:text-zinc-900');
  });

  // Set active class on main menu buttons if applicable
  let mainNavBtn = document.getElementById('nav-' + tabId.split('-')[0]);
  if (mainNavBtn) {
    mainNavBtn.className = "w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all hover:bg-cream bg-primary text-zinc-900 shadow-sm border border-primary/20";
  }

  activeTab = tabId;
  lucide.createIcons();

  if (mobileSidebarOpen) {
    closeMobileSidebar();
  }
};

// Initialize sidebar and mobile menu functions (copied from original)
function toggleMobileSidebar() {
  let sidebar = document.getElementById('main-sidebar');
  let overlay = document.getElementById('mobile-sidebar-overlay');
  if (sidebar.classList.contains('-translate-x-full')) {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden');
    mobileSidebarOpen = true;
  } else {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
    mobileSidebarOpen = false;
  }
}

function closeMobileSidebar() {
  let sidebar = document.getElementById('main-sidebar');
  let overlay = document.getElementById('mobile-sidebar-overlay');
  sidebar.classList.add('-translate-x-full');
  overlay.classList.add('hidden');
  mobileSidebarOpen = false;
}

window.addEventListener('resize', () => {
  if (window.innerWidth >= 768) {
    closeMobileSidebar();
  }
});



// Kategori yang dipilih di kasir ('' = semua). Pencarian dan kategori berlaku bersamaan.
let posCategory = '';

function renderPOSCategories() {
  const box = document.getElementById('pos-category-filters');
  if (!box) return;
  // Hanya kategori yang punya produk aktif, mengikuti urutan di master data.
  const used = new Set(state.products.filter(p => p.status === 'active').map(p => p.category?.id));
  const categories = state.categories.filter(c => used.has(c.id)).sort((a, b) => a.id - b.id);
  if (!categories.some(c => String(c.id) === posCategory)) posCategory = '';

  box.replaceChildren(...[{ id: '', name: 'Semua' }, ...categories].map(c => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pos-chip';
    button.dataset.category = String(c.id);
    button.setAttribute('aria-pressed', String(String(c.id) === posCategory));
    button.textContent = c.name;
    button.addEventListener('click', () => {
      posCategory = button.dataset.category;
      box.querySelectorAll('.pos-chip').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
      filterPOSCatalog();
      document.getElementById('pos-catalog-grid').scrollTop = 0;
    });
    return button;
  }));
}

function filterPOSCatalog() {
  const words = (document.getElementById('pos-search-input')?.value || '').toLowerCase().split(/\s+/).filter(Boolean);
  const cards = document.querySelectorAll('#pos-catalog-grid > [data-product-id]');
  const products = new Map(state.products.map(p => [String(p.id), p]));
  let shown = 0;
  cards.forEach(card => {
    const p = products.get(card.dataset.productId);
    const text = [p?.name, p?.sku, p?.barcode, p?.brand?.name, p?.category?.name].filter(Boolean).join(' ').toLowerCase();
    const match = (posCategory === '' || String(p?.category?.id) === posCategory) && words.every(w => text.includes(w));
    card.style.display = match ? 'flex' : 'none';
    if (match) shown += 1;
  });
  const empty = document.getElementById('pos-no-result');
  if (empty) empty.hidden = shown > 0 || cards.length === 0;
}

function populateSelects() {
  // Customer select in POS
  let select = document.getElementById('pos-customer-select');
  if (select) {
    // Nilai opsi = indeks di state.customers. -1 = pelanggan umum,
    // selalu tersedia walau belum ada pelanggan terdaftar.
    const previous = select.value;
    select.replaceChildren(new Option(GENERAL_CUSTOMER_LABEL, String(GENERAL_CUSTOMER_INDEX)));
    state.customers.forEach((c, idx) => {
      select.appendChild(new Option(`${c.name} (${c.type})`, String(idx)));
    });
    // Pertahankan pilihan kasir saat data dimuat ulang (mis. setelah checkout).
    if ([...select.options].some(o => o.value === previous)) select.value = previous;
  }

  // SKU filter in Kartu Stok
  let skuSelect = document.getElementById('kartu-stok-sku-filter');
  if (skuSelect) {
    skuSelect.innerHTML = '<option value="">Pilih SKU Produk</option>';
    state.products.forEach(p => {
      skuSelect.innerHTML += `<option value="${p.sku}">${p.name} (${p.sku})</option>`;
    });
  }

  // Add Product modal & Transfer modal Selects
  let tfProd = document.getElementById('tf-product');
  if (tfProd) {
    tfProd.innerHTML = '';
    state.products.forEach(p => {
      tfProd.innerHTML += `<option value="${p.id}">${p.name}</option>`;
    });
  }

  // Category selects
  let categorySelects = document.querySelectorAll('select[data-category-select]');
  categorySelects.forEach(select => {
    select.innerHTML = '<option value="">Pilih Kategori</option>';
    state.categories.forEach(c => {
      select.innerHTML += `<option value="${c.id}">${c.name}</option>`;
    });
  });

  // Filter kategori di halaman Produk mencocokkan nama, bukan id.
  const categoryFilter = document.getElementById('prod-filter-category');
  if (categoryFilter) {
    const previous = categoryFilter.value;
    categoryFilter.replaceChildren(new Option('Semua Kategori', ''), ...state.categories.map(c => new Option(c.name, c.name)));
    categoryFilter.value = [...categoryFilter.options].some(o => o.value === previous) ? previous : '';
  }

  // Brand selects
  let brandSelects = document.querySelectorAll('select[data-brand-select]');
  brandSelects.forEach(select => {
    select.innerHTML = '<option value="">Pilih Brand</option>';
    state.brands.forEach(b => {
      select.innerHTML += `<option value="${b.id}">${b.name}</option>`;
    });
  });

  // Unit selects & datalist suggestions
  let unitSelects = document.querySelectorAll('select[data-unit-select]');
  unitSelects.forEach(select => {
    select.innerHTML = '<option value="">Pilih Satuan</option>';
    state.units.forEach(u => {
      select.innerHTML += `<option value="${u.id}">${escHtml(u.name)}</option>`;
    });
  });

  let unitList = document.getElementById('new-prod-unit-list');
  if (unitList) {
    unitList.innerHTML = state.units.map(u => `<option value="${escHtml(u.name)}"></option>`).join('');
  }

  // Warehouse selects
  let warehouseSelects = document.querySelectorAll('select[data-warehouse-select]');
  warehouseSelects.forEach(select => {
    select.innerHTML = '<option value="">Pilih Gudang</option>';
    state.warehouses.forEach(w => {
      select.innerHTML += `<option value="${w.id}">${w.name}</option>`;
    });
  });
}

// Export functions for use in HTML windows
window.saveProduct = saveProduct;
window.deleteProduct = deleteProduct;
window.loadDashboardData = loadDashboardData;
window.openTransferModal = openTransferModal;
window.closeTransferModal = closeTransferModal;
window.saveTransfer = saveTransfer;
window.approveTransfer = approveTransfer;
// Exported helpers updated
window.openPaymentModal = openPaymentModal;
window.closePaymentModal = closePaymentModal;
window.selectPaymentMethod = selectPaymentMethod;
window.presetCashAmount = presetCashAmount;
window.calculateChange = calculateChange;
window.processPOSCheckout = processPOSCheckout;
window.closeReceiptModal = closeReceiptModal;
window.updateLiveReceiptPreview = updateLiveReceiptPreview;
window.saveReceiptSettingsSim = saveReceiptSettingsSim;
window.addToPOSCart = addToPOSCart;
window.changeCartQty = changeCartQty;
window.clearPOSCart = clearPOSCart;
window.recalculatePOSCartTotal = recalculatePOSCartTotal;
window.renderPOSCart = renderPOSCart;
window.populateSelects = populateSelects;
window.filterPOSCatalog = filterPOSCatalog;
window.toggleMobileSidebar = toggleMobileSidebar;
window.closeMobileSidebar = closeMobileSidebar;
window.switchTab = window.switchTab || function(tabId) {
  document.querySelectorAll('#workspace-content [id^="section-"]').forEach(div => div.classList.add('hidden'));

  let targetDiv = document.getElementById('section-' + tabId);
  if (targetDiv) {
    targetDiv.classList.remove('hidden');
  }

  // Remove active classes from navigation items
  document.querySelectorAll('#main-navigation button').forEach(btn => {
    btn.className = btn.className.replace('bg-primary text-zinc-900 shadow-sm border border-primary/20', 'text-zinc-700 hover:text-zinc-900');
  });

  // Set active class on main menu buttons if applicable
  let mainNavBtn = document.getElementById('nav-' + tabId.split('-')[0]);
  if (mainNavBtn) {
    mainNavBtn.className = "w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all hover:bg-cream bg-primary text-zinc-900 shadow-sm border border-primary/20";
  }

  activeTab = tabId;

  if (window.location.hash !== '#' + tabId) {
    window.location.hash = tabId;
  }

  lucide.createIcons();

  if (mobileSidebarOpen) {
    closeMobileSidebar();
  }
};
