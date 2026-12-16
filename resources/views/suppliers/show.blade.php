<x-app-layout title="Detail Supplier {{ $supplier->name }}">
    <x-slot name="header">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="text-slate-600 hover:text-slate-900">Dashboard</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <a href="{{ route('suppliers.index') }}" class="text-slate-600 hover:text-slate-900">Data Supplier</a>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="font-semibold text-slate-900">{{ $supplier->code }}</span>
        </nav>
    </x-slot>

    <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded">{{ $supplier->code }}</span>
                <span class="rounded border px-2 py-0.5 text-xs font-medium {{ $supplier->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                    {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">{{ $supplier->name }}</h1>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-2 pt-2 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Kontak (PIC)</dt>
                    <dd class="text-slate-900">{{ $supplier->contact_person ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Telepon / Email</dt>
                    <dd class="text-slate-900">{{ $supplier->phone ?: '-' }}{{ $supplier->email ? ' / ' . $supplier->email : '' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">Alamat</dt>
                    <dd class="text-slate-700">{{ $supplier->address ?: '-' }}</dd>
                </div>
                @if ($supplier->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Catatan</dt>
                        <dd class="text-slate-700">{{ $supplier->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            @can('suppliers.update')
                <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-sm font-medium rounded-md">
                    Ubah Supplier
                </a>
            @endcan
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Pasokan Barang</h2>
            <p class="text-xs text-slate-600">Dokumen transaksi barang masuk yang berasal dari supplier ini.</p>
        </div>

        @if ($inboundTransactions->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-medium text-slate-900">Belum ada riwayat pasokan barang.</p>
                <p class="mt-1 text-sm text-slate-600">Riwayat dokumen barang masuk dari supplier ini akan tercatat otomatis setelah transaksi dibuat.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">No. Dokumen</th>
                            <th scope="col" class="px-5 py-3">Tanggal</th>
                            <th scope="col" class="px-5 py-3">Gudang Tujuan</th>
                            <th scope="col" class="px-5 py-3">Referensi</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($inboundTransactions as $trx)
                            <tr>
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $trx->document_number }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-700 tabular-nums">{{ $trx->date?->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5 text-slate-800">{{ $trx->warehouse?->name }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-700">{{ $trx->reference_no ?: '-' }}</td>
                                <td class="px-5 py-3.5 text-xs font-medium text-slate-800">{{ strtoupper($trx->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($inboundTransactions->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                    {{ $inboundTransactions->links() }}
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
