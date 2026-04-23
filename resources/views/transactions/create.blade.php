@extends('layouts.app')

@section('title', 'Buat Nota Baru')

@section('content')
<div class="animate-fade-in-up" x-data="notaForm()">

    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center gap-3 mb-2">
            <a href="{{ route('transactions.index') }}" class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold gradient-text">Nota Transaksi Baru</h1>
                <p class="text-sm text-gray-500 mt-1">No. Nota: <span class="text-brand-400 font-mono font-semibold">{{ $notaNumber }}</span></p>
            </div>
        </div>
    </div>

    <form action="{{ route('transactions.store') }}" method="POST" @submit="handleSubmit">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- ==================== LEFT COLUMN: Transaction Details ==================== -->
            <div class="lg:col-span-2 space-y-6">

                <!-- Jual / Beli Toggle -->
                <div class="glass rounded-2xl p-6">
                    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-4">Jenis Transaksi</h2>
                    <div class="flex items-center gap-6">
                        <div class="toggle-container">
                            <label class="toggle-option cursor-pointer" :class="{ 'active-jual': type === 'JUAL' }" @click="type = 'JUAL'">
                                <input type="radio" name="type" value="JUAL" x-model="type" class="sr-only">
                                JUAL
                            </label>
                            <label class="toggle-option cursor-pointer" :class="{ 'active-beli': type === 'BELI' }" @click="type = 'BELI'">
                                <input type="radio" name="type" value="BELI" x-model="type" class="sr-only">
                                BELI
                            </label>
                        </div>
                        <div class="text-xs text-gray-500">
                            <div x-show="type === 'JUAL'" x-transition class="flex items-center gap-2 text-amber-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                <span>Nasabah <strong>menukar IDR &rarr; Valas</strong> (Uang keluar dari kasir)</span>
                            </div>
                            <div x-show="type === 'BELI'" x-transition class="flex items-center gap-2 text-emerald-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
                                <span>Nasabah <strong>menukar Valas &rarr; IDR</strong> (Uang masuk ke kasir)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Item Valas (Dynamic Rows) -->
                <div class="glass rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">Detail Valas</h2>
                        <button type="button" @click="addItem()"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 text-brand-300 border border-brand-500/30 hover:bg-brand-600/30 transition-all flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Tambah Baris
                        </button>
                    </div>

                    <!-- Table Header -->
                    <div class="grid grid-cols-12 gap-3 mb-2 px-1">
                        <div class="col-span-1 text-[10px] text-gray-500 font-semibold uppercase">#</div>
                        <div class="col-span-3 text-[10px] text-gray-500 font-semibold uppercase">Mata Uang</div>
                        <div class="col-span-2 text-[10px] text-gray-500 font-semibold uppercase">Jumlah</div>
                        <div class="col-span-3 text-[10px] text-gray-500 font-semibold uppercase">Kurs Satuan</div>
                        <div class="col-span-2 text-[10px] text-gray-500 font-semibold uppercase text-right">Subtotal</div>
                        <div class="col-span-1"></div>
                    </div>

                    <!-- Dynamic Rows -->
                    <div class="space-y-3">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="grid grid-cols-12 gap-3 items-center group bg-white/5 p-2 rounded-xl border border-white/5 hover:border-brand-500/30 transition-all" x-transition>
                                <!-- Row Number -->
                                <div class="col-span-1 flex justify-center">
                                    <span class="w-6 h-6 rounded-md bg-brand-500/10 flex items-center justify-center text-[10px] text-brand-400 font-mono font-bold" x-text="index + 1"></span>
                                </div>
                                <!-- Currency -->
                                <div class="col-span-3">
                                    <div class="relative">
                                        <div class="absolute left-2.5 top-1/2 -translate-y-1/2 flex items-center pointer-events-none">
                                            <span class="fi text-[14px]" :class="'fi-' + getFlagCode(item.currency_code)"></span>
                                        </div>
                                        <input type="text"
                                               :name="'items[' + index + '][currency_code]'"
                                               x-model="item.currency_code"
                                               @input="item.currency_code = item.currency_code.toUpperCase()"
                                               placeholder="cth: USD"
                                               list="currency_list"
                                               maxlength="10"
                                               class="form-input w-full rounded-xl pl-9 pr-3 py-2 text-sm font-mono uppercase" required autocomplete="off">
                                    </div>
                                </div>
                                <!-- Amount -->
                                <div class="col-span-2">
                                    <input type="number" step="any" min="0"
                                           :name="'items[' + index + '][amount]'"
                                           x-model.number="item.amount"
                                           @input="calculateRow(index)"
                                           placeholder="0"
                                           class="form-input w-full rounded-xl px-3 py-2 text-sm font-mono text-right" required>
                                </div>
                                <!-- Rate -->
                                <div class="col-span-3">
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-500 font-bold">Rp</span>
                                        <input type="number" step="any" min="0"
                                               :name="'items[' + index + '][rate]'"
                                               x-model.number="item.rate"
                                               @input="calculateRow(index)"
                                               placeholder="Harga"
                                               class="form-input w-full rounded-xl pl-8 pr-3 py-2 text-sm font-mono text-right" required>
                                    </div>
                                </div>
                                <!-- Total -->
                                <div class="col-span-2 text-right">
                                    <span class="text-xs font-mono font-bold" :class="item.total > 0 ? (type === 'JUAL' ? 'text-amber-400' : 'text-emerald-400') : 'text-gray-600'" x-text="'Rp ' + formatNumber(item.total)"></span>
                                </div>
                                <!-- Remove Button -->
                                <div class="col-span-1 text-center">
                                    <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                            class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 flex items-center justify-center hover:bg-red-500/20 transition-colors opacity-0 group-hover:opacity-100">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Grand Total -->
                    <div class="mt-6 pt-6 border-t border-white/10">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xs font-semibold text-gray-500 uppercase tracking-widest">Grand Total (IDR)</span>
                                <div class="text-[10px] text-gray-500 italic mt-1" x-show="grandTotal > 0">
                                    "Terbilang: <span x-text="terbilang(grandTotal)"></span> Rupiah"
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-2xl font-black font-mono tracking-tighter" :class="type === 'JUAL' ? 'text-amber-400' : 'text-emerald-400'" x-text="'Rp ' + formatNumber(grandTotal)"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================== RIGHT COLUMN: Customer Data ==================== -->
            <div class="space-y-6">

                <!-- Customer Info -->
                <div class="glass rounded-2xl overflow-hidden">
                    <div class="p-1.5 flex gap-1 bg-white/5">
                        <button type="button" @click="customerType = 'PERORANGAN'"
                                class="flex-1 py-2 text-[10px] font-bold uppercase tracking-wider rounded-lg transition-all"
                                :class="customerType === 'PERORANGAN' ? 'bg-brand-600 text-white' : 'text-gray-500 hover:text-white'">
                            Perorangan
                        </button>
                        <button type="button" @click="customerType = 'PERUSAHAAN'"
                                class="flex-1 py-2 text-[10px] font-bold uppercase tracking-wider rounded-lg transition-all"
                                :class="customerType === 'PERUSAHAAN' ? 'bg-brand-600 text-white' : 'text-gray-500 hover:text-white'">
                            Perusahaan
                        </button>
                        <input type="hidden" name="customer_type" x-model="customerType">
                    </div>
                    
                    <div class="p-6 space-y-4">
                        <!-- No. Telp -->
                        <div>
                            <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block flex justify-between">
                                <span>No Telp <span class="text-red-400">*</span></span>
                                <span x-show="isFetching" class="animate-pulse text-brand-400 normal-case font-normal italic">checking...</span>
                                <span x-show="customerFound" class="text-emerald-400 normal-case font-normal italic">data ditemukan ✓</span>
                            </label>
                            <input type="text" name="customer_phone" x-model="customerPhone" @blur="fetchCustomerData" required
                                   class="form-input w-full rounded-xl px-4 py-2.5 text-sm font-semibold" placeholder="08xxxxxxxxxx">
                        </div>

                        <!-- Nama -->
                        <div>
                            <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Nama Lengkap <span class="text-red-400">*</span></label>
                            <input type="text" name="customer_name" x-model="customerName" required
                                   class="form-input w-full rounded-xl px-4 py-2.5 text-sm font-semibold" :placeholder="customerType === 'PERUSAHAAN' ? 'Nama Perusahaan' : 'Nama Sesuai KTP'">
                        </div>

                        <!-- Identitas -->
                        <div class="grid grid-cols-2 gap-3">
                            <div class="col-span-2">
                                <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">No. ID / KTP / Paspor</label>
                                <input type="text" name="customer_id_number" x-model="customerIdNumber" class="form-input w-full rounded-xl px-4 py-2.5 text-sm" placeholder="Nomor identitas">
                            </div>
                            <div>
                                <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Lahir di</label>
                                <input type="text" name="customer_birthplace" x-model="customerBirthplace" class="form-input w-full rounded-xl px-4 py-2.5 text-sm" placeholder="Kota">
                            </div>
                            <div>
                                <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Tgl Lahir</label>
                                <input type="date" name="customer_birthdate" x-model="customerBirthdate" class="form-input w-full rounded-xl px-4 py-2.5 text-sm">
                            </div>
                        </div>

                        <!-- Detail Lainnya -->
                        <div x-show="customerType === 'PERORANGAN'" x-transition>
                            <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Jenis Kelamin <span class="text-red-400">*</span></label>
                            <div class="flex gap-2">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="gender" value="PRIA" x-model="gender" class="sr-only peer" required>
                                    <div class="text-center py-2 rounded-xl border border-white/5 text-[10px] font-bold uppercase text-gray-500 peer-checked:border-blue-500/50 peer-checked:bg-blue-600/20 peer-checked:text-blue-300 transition-all">Pria</div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="gender" value="WANITA" x-model="gender" class="sr-only peer">
                                    <div class="text-center py-2 rounded-xl border border-white/5 text-[10px] font-bold uppercase text-gray-500 peer-checked:border-pink-500/50 peer-checked:bg-pink-600/20 peer-checked:text-pink-300 transition-all">Wanita</div>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Pekerjaan</label>
                                <input type="text" name="occupation" x-model="occupation" class="form-input w-full rounded-xl px-4 py-2.5 text-[11px]" placeholder="cth: Karyawan">
                            </div>
                            <div>
                                <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Warganegara</label>
                                <input type="text" name="nationality" x-model="nationality" value="Indonesia" class="form-input w-full rounded-xl px-4 py-2.5 text-[11px]">
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">Alamat Domisili</label>
                            <textarea name="address" x-model="address" rows="2" class="form-input w-full rounded-xl px-4 py-2 text-[11px]" placeholder="Alamat lengkap..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="glass rounded-2xl p-6">
                    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-4">Metode Bayar</h2>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="CASH" x-model="paymentMethod" class="sr-only peer">
                                <div class="text-center py-3 rounded-xl border border-white/10 text-xs font-bold text-gray-500 peer-checked:border-emerald-500/50 peer-checked:bg-emerald-600/10 peer-checked:text-emerald-400 transition-all flex flex-col items-center gap-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    CASH / TUNAI
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="TRANSFER" x-model="paymentMethod" class="sr-only peer">
                                <div class="text-center py-3 rounded-xl border border-white/10 text-xs font-bold text-gray-500 peer-checked:border-cyan-500/50 peer-checked:bg-cyan-600/10 peer-checked:text-cyan-300 transition-all flex flex-col items-center gap-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                                    TRANSFER
                                </div>
                            </label>
                        </div>

                        <!-- Bank Account -->
                        <div x-show="paymentMethod === 'TRANSFER'" x-transition>
                            <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wide mb-1.5 block">No. Rekening Bank <span class="text-red-400">*</span></label>
                            <input type="text" name="bank_account_number" :required="paymentMethod === 'TRANSFER'"
                                   class="form-input w-full rounded-xl px-4 py-2.5 text-sm font-mono text-cyan-300 placeholder:text-cyan-900" placeholder="cth: BCA 1234567890">
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" :disabled="isSubmitting"
                        class="w-full py-4 rounded-2xl text-sm font-black uppercase tracking-widest text-white shadow-xl transition-all duration-300 hover:scale-[1.02] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
                        :class="type === 'JUAL' ? 'bg-gradient-to-r from-amber-600 to-amber-500 shadow-amber-600/20' : 'bg-gradient-to-r from-emerald-600 to-emerald-500 shadow-emerald-600/20'">
                    <span x-show="!isSubmitting" class="flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan & Cetak Nota
                    </span>
                    <span x-show="isSubmitting" class="flex items-center justify-center gap-2">
                        <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        Sedang Menyimpan...
                    </span>
                </button>

            </div>
        </div>
    </form>
</div>

<datalist id="currency_list">
    <option value="USD">
    <option value="SGD">
    <option value="EUR">
    <option value="AUD">
    <option value="GBP">
    <option value="JPY">
    <option value="CNY">
    <option value="HKD">
    <option value="SAR">
    <option value="MYR">
    <option value="THB">
    <option value="KRW">
    <option value="TWD">
    <option value="CAD">
    <option value="CHF">
</datalist>

@push('scripts')
<script>
function notaForm() {
    return {
        type: 'JUAL',
        customerPhone: '',
        customerType: 'PERORANGAN',
        customerName: '',
        customerBirthplace: '',
        customerBirthdate: '',
        customerIdNumber: '',
        gender: 'PRIA',
        occupation: '',
        nationality: 'Indonesia',
        address: '',
        paymentMethod: 'CASH',
        isSubmitting: false,
        isFetching: false,
        customerFound: false,
        items: [
            { currency_code: '', amount: null, rate: null, total: 0 }
        ],

        get grandTotal() {
            return this.items.reduce((sum, item) => sum + (item.total || 0), 0);
        },

        addItem() {
            this.items.push({ currency_code: '', amount: null, rate: null, total: 0 });
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        calculateRow(index) {
            const item = this.items[index];
            item.total = (parseFloat(item.amount) || 0) * (parseFloat(item.rate) || 0);
        },

        formatNumber(num) {
            if (!num || num === 0) return '0';
            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 4
            }).format(num);
        },

        getFlagCode(code) {
            if (!code) return 'empty';
            const map = {
                'USD': 'us', 'SGD': 'sg', 'EUR': 'eu', 'AUD': 'au',
                'GBP': 'gb', 'JPY': 'jp', 'CNY': 'cn', 'HKD': 'hk',
                'SAR': 'sa', 'MYR': 'my', 'THB': 'th', 'KRW': 'kr',
                'TWD': 'tw', 'CAD': 'ca', 'CHF': 'ch', 'IDR': 'id',
                'VND': 'vn', 'PHP': 'ph'
            };
            return map[code.toUpperCase()] || 'un';
        },

        async fetchCustomerData() {
            if (!this.customerPhone || this.customerPhone.length < 5) {
                this.customerFound = false;
                return;
            }
            
            this.isFetching = true;
            this.customerFound = false;
            
            try {
                const response = await fetch(`/transactions/api/customer/${this.customerPhone}`);
                const data = await response.json();
                
                if (data.found) {
                    this.customerFound = true;
                    this.customerType = data.customer_type || 'PERORANGAN';
                    this.customerName = data.customer_name || '';
                    this.customerBirthplace = data.customer_birthplace || '';
                    this.customerBirthdate = data.customer_birthdate || '';
                    this.customerIdNumber = data.customer_id_number || '';
                    this.gender = data.gender || 'PRIA';
                    this.occupation = data.occupation || '';
                    this.nationality = data.nationality || 'Indonesia';
                    this.address = data.address || '';
                }
            } catch (e) {
                console.error('Failed to fetch customer data', e);
            } finally {
                this.isFetching = false;
            }
        },

        terbilang(n) {
            if (n === 0) return 'Nol';
            const units = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan'];
            const tens = ['', 'Sepuluh', 'Dua Puluh', 'Tiga Puluh', 'Empat Puluh', 'Lima Puluh', 'Enam Puluh', 'Tujuh Puluh', 'Delapan Puluh', 'Sembilan Puluh'];
            
            function convert(num) {
                if (num < 10) return units[num];
                if (num < 20) {
                    if (num === 10) return 'Sepuluh';
                    if (num === 11) return 'Sebelas';
                    return units[num % 10] + ' Belas';
                }
                if (num < 100) return tens[Math.floor(num / 10)] + (num % 10 !== 0 ? ' ' + units[num % 10] : '');
                if (num < 1000) return (Math.floor(num / 100) === 1 ? 'Seratus' : units[Math.floor(num / 100)] + ' Ratus') + (num % 100 !== 0 ? ' ' + convert(num % 100) : '');
                if (num < 1000000) return (Math.floor(num / 1000) === 1 ? 'Seribu' : convert(Math.floor(num / 1000)) + ' Ribu') + (num % 1000 !== 0 ? ' ' + convert(num % 1000) : '');
                if (num < 1000000000) return convert(Math.floor(num / 1000000)) + ' Juta' + (num % 1000000 !== 0 ? ' ' + convert(num % 1000000) : '');
                return convert(Math.floor(num / 1000000000)) + ' Miliar' + (num % 1000000000 !== 0 ? ' ' + convert(num % 1000000000) : '');
            }
            
            return convert(Math.floor(n));
        },

        handleSubmit(e) {
            const valid = this.items.every(item => item.currency_code && item.amount > 0 && item.rate > 0);
            if (!valid) {
                e.preventDefault();
                alert('Silakan lengkapi semua baris valas.');
                return false;
            }
            this.isSubmitting = true;
            return true;
        }
    }
}
</script>
@endpush
@endsection
