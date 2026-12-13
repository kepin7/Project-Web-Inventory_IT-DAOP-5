<template>
    <Head title="Pergerakan Stok" />

    <DashboardLayout>
        <!-- Header Section -->
        <div
            class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4"
        >
            <div>
                <h1 class="text-[28px] font-medium text-gray-800">
                    Pergerakan Stok
                </h1>
                <p class="text-gray-400 text-sm mt-1">
                    Lacak dan kelola alur keluar masuk barang inventaris
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button
                    @click="openAddModal"
                    class="px-5 py-2.5 bg-[#1e1b4b] hover:bg-[#312e81] text-white text-sm font-medium rounded-lg shadow-sm transition-colors flex items-center gap-2"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 4v16m8-8H4"
                        ></path>
                    </svg>
                    Pergerakan Baru
                </button>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Stock In -->
            <div
                class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative"
            >
                <div class="flex justify-between items-start mb-6">
                    <div
                        class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center"
                    >
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M19 5L5 19m0 0V9m0 10h10"
                            />
                        </svg>
                    </div>
                </div>
                <div
                    class="text-sm font-medium text-gray-400 mb-1 truncate"
                    :title="periodLabel"
                >
                    Total Stok Masuk ({{ periodLabel }})
                </div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="text-3xl font-bold text-gray-900">
                        {{ summary.in }}
                        <span class="text-lg font-semibold text-gray-500"
                            >Trx</span
                        >
                    </div>
                    <template v-if="summary.in + summary.out > 0">
                        <div
                            class="flex items-center gap-1 text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-md border border-emerald-100/50 mt-1"
                        >
                            <svg
                                class="w-3 h-3"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="3"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25"
                                />
                            </svg>
                            {{ getPercentage(summary.in) }}%
                        </div>
                    </template>
                </div>
            </div>

            <!-- Stock Out -->
            <div
                class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative"
            >
                <div class="flex justify-between items-start mb-6">
                    <div
                        class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center"
                    >
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M5 19L19 5m0 0v10m0-10H9"
                            />
                        </svg>
                    </div>
                </div>
                <div
                    class="text-sm font-medium text-gray-400 mb-1 truncate"
                    :title="periodLabel"
                >
                    Total Stok Keluar ({{ periodLabel }})
                </div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="text-3xl font-bold text-gray-900">
                        {{ summary.out }}
                        <span class="text-lg font-semibold text-gray-500"
                            >Trx</span
                        >
                    </div>
                    <template v-if="summary.in + summary.out > 0">
                        <div
                            class="flex items-center gap-1 text-[11px] font-bold text-red-600 bg-red-50 px-2 py-1 rounded-md border border-red-100/50 mt-1"
                        >
                            <svg
                                class="w-3 h-3"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="3"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M4.5 4.5l15 15m0 0h-11.25m11.25 0V8.25"
                                />
                            </svg>
                            {{ getPercentage(summary.out) }}%
                        </div>
                    </template>
                </div>
            </div>

            <!-- Net Movement -->
            <div
                class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-center"
            >
                <div class="text-sm font-medium text-gray-400 mb-1">
                    Net Movement
                </div>
                <div class="text-3xl font-bold text-gray-900 mb-6">
                    {{ summary.in + summary.out }}
                    <span class="text-lg font-semibold text-gray-500">Trx</span>
                </div>

                <div
                    class="w-full h-3 flex rounded-full overflow-hidden bg-gray-100 mb-2"
                >
                    <div
                        class="bg-[#1e1b4b] h-full"
                        :style="{ width: getPercentage(summary.in) + '%' }"
                    ></div>
                    <div
                        class="bg-[#ff8b3d] h-full"
                        :style="{ width: getPercentage(summary.out) + '%' }"
                    ></div>
                </div>
                <div class="flex justify-between text-xs font-bold uppercase">
                    <div class="text-[#1e1b4b]">
                        IN ({{ getPercentage(summary.in) }}%)
                    </div>
                    <div class="text-[#ff8b3d]">
                        OUT ({{ getPercentage(summary.out) }}%)
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Section -->
        <div
            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden"
        >
            <!-- Table Header Filters -->
            <div
                class="p-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4"
            >
                <div
                    class="flex flex-col md:flex-row items-center gap-3 w-full md:w-auto"
                >
                    <div
                        class="flex items-center bg-gray-50 border border-gray-200 rounded-lg px-2 shrink-0 focus-within:ring-1 focus-within:ring-[#312e81] focus-within:border-[#312e81] w-full md:w-auto"
                    >
                        <svg
                            class="w-4 h-4 text-gray-400 mx-1"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            ></path>
                        </svg>
                        <input
                            v-model="params.search"
                            type="text"
                            placeholder="Cari barang, PIC, atau ID transaksi"
                            class="border-0 bg-transparent py-2 px-2 text-sm font-medium focus:ring-0 text-gray-700 outline-none w-full md:w-[220px]"
                        />
                    </div>

                    <select
                        v-model="params.type"
                        class="bg-gray-50 border border-gray-200 text-gray-700 text-sm rounded-lg focus:ring-[#312e81] focus:border-[#312e81] block w-full md:w-[150px] py-2 px-3"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="in">Stock In</option>
                        <option value="out">Stock Out</option>
                    </select>
                </div>

                <div
                    class="flex items-center bg-gray-50 border border-gray-200 rounded-lg px-2 shrink-0 focus-within:ring-1 focus-within:ring-[#312e81] focus-within:border-[#312e81] w-full md:w-auto"
                >
                    <input
                        v-model="params.date_start"
                        type="date"
                        class="border-0 bg-transparent py-2 px-2 text-sm font-medium focus:ring-0 text-gray-700 outline-none w-[125px]"
                        title="Dari Tanggal"
                    />
                    <span class="text-gray-400 font-medium mx-1">-</span>
                    <input
                        v-model="params.date_end"
                        type="date"
                        class="border-0 bg-transparent py-2 px-2 text-sm font-medium focus:ring-0 text-gray-700 outline-none w-[125px]"
                        title="Sampai Tanggal"
                    />
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table
                    class="w-full text-left border-collapse border-t border-indigo-100/50"
                >
                    <thead>
                        <tr
                            class="bg-indigo-50/30 text-gray-500 uppercase text-[11px] font-bold tracking-wider"
                        >
                            <th class="px-4 py-3 border-b border-indigo-100/50">
                                BARANG
                            </th>
                            <th class="px-4 py-3 border-b border-indigo-100/50">
                                LOKASI
                            </th>
                            <th
                                class="px-4 py-3 border-b border-indigo-100/50 text-center"
                            >
                                TIPE
                            </th>
                            <th
                                class="px-4 py-3 border-b border-indigo-100/50 text-center"
                            >
                                JUMLAH
                            </th>
                            <th class="px-4 py-3 border-b border-indigo-100/50">
                                TANGGAL
                            </th>
                            <th class="px-4 py-3 border-b border-indigo-100/50">
                                PIC
                            </th>
                            <th class="px-4 py-3 border-b border-indigo-100/50">
                                CATATAN
                            </th>
                            <th
                                class="px-4 py-3 border-b border-indigo-100/50 text-right"
                            >
                                AKSI
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="text-sm text-gray-600 divide-y divide-gray-50"
                    >
                        <tr
                            v-for="tx in movements.data"
                            :key="tx.transaction_id"
                            class="hover:bg-gray-50/50 transition-colors"
                        >
                            <td
                                class="px-4 py-3 whitespace-nowrap font-semibold text-gray-800"
                            >
                                <div v-if="tx.spare_part">
                                    {{ tx.spare_part.brand }} -
                                    {{ tx.spare_part.type }}
                                </div>
                                <div v-else>-</div>
                                <div class="mt-0.5 text-xs font-normal font-mono text-gray-500">
                                    {{ tx.transaction_id }}
                                </div>
                            </td>
                            <td
                                class="px-4 py-3 whitespace-nowrap text-gray-600 text-[13px] font-medium max-w-[180px]"
                            >
                                <template v-if="tx.location">
                                    <div class="inline-flex items-start gap-1.5 min-w-0">
                                        <svg
                                            class="w-3.5 h-3.5 text-gray-400 mt-0.5 flex-shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                            ></path>
                                        </svg>
                                        <div class="min-w-0">
                                            <div class="truncate">{{ tx.location.name || "-" }}</div>
                                            <div v-if="tx.location.placement" class="text-[11px] font-normal text-gray-400 truncate">
                                                {{ tx.location.placement }}
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <span
                                        class="inline-flex items-center gap-1"
                                        :title="tx.destination"
                                        ><svg
                                            class="w-3.5 h-3.5 text-gray-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                            ></path>
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                            ></path>
                                        </svg>
                                        {{ tx.destination || "-" }}</span
                                    >
                                </template>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <span
                                    v-if="tx.type === 'in'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#eceef9] text-[#312e81]"
                                >
                                    <svg
                                        class="w-3 h-3"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        viewBox="0 0 24 24"
                                        style="transform: scale(-1, 1)"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M19 14l-7 7m0 0l-7-7m7 7V3"
                                        ></path>
                                    </svg>
                                    Masuk
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#fff0e5] text-[#d97706]"
                                >
                                    <svg
                                        class="w-3 h-3"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M5 10l7-7m0 0l7 7m-7-7v18"
                                        ></path>
                                    </svg>
                                    Keluar
                                </span>
                            </td>
                            <td
                                class="px-4 py-3 whitespace-nowrap text-center font-bold"
                            >
                                <span
                                    v-if="tx.type === 'in'"
                                    class="text-[#312e81]"
                                    >+{{ tx.quantity }}</span
                                >
                                <span v-else class="text-[#d97706]"
                                    >-{{ tx.quantity }}</span
                                >
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-[13px]">
                                {{ formatDate(tx.date) }}
                            </td>
                            <td class="px-4 py-3 text-[13px]">
                                {{ tx.pic_name || "-" }}
                            </td>
                            <td
                                class="px-4 py-3 text-[13px] text-gray-500 max-w-[150px] truncate"
                            >
                                {{ tx.notes || "-" }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <button
                                    @click="viewDetails(tx.transaction_id)"
                                    class="inline-flex items-center gap-1.5 px-2 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors"
                                >
                                    <svg
                                        class="w-4 h-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                        ></path>
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                        ></path>
                                    </svg>
                                    Detail
                                </button>
                            </td>
                        </tr>
                        <tr
                            v-if="
                                !movements.data || movements.data.length === 0
                            "
                        >
                            <td
                                colspan="8"
                                class="px-4 py-8 text-center text-gray-400"
                            >
                                Tidak ada data pergerakan stok.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="movements.links && movements.links.length > 3"
                class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between"
            >
                <div class="text-xs text-gray-500">
                    Menampilkan {{ movements.from || 0 }} sampai
                    {{ movements.to || 0 }} dari {{ movements.total }} data
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, i) in movements.links" :key="i">
                        <div
                            v-if="link.url === null"
                            class="px-3 py-1 text-xs text-gray-400 bg-white border border-gray-200 rounded-md cursor-not-allowed"
                            v-html="link.label"
                        ></div>
                        <Link
                            v-else
                            :href="link.url"
                            class="px-3 py-1 text-xs font-medium rounded-md border"
                            :class="
                                link.active
                                    ? 'bg-[#1e1b4b] text-white border-[#1e1b4b]'
                                    : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'
                            "
                            v-html="link.label"
                        ></Link>
                    </template>
                </div>
            </div>
            <div
                v-else
                class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between text-xs text-gray-500"
            >
                Menampilkan {{ movements.data.length }} data dari
                {{ movements.total }}
            </div>
        </div>

        <!-- MODAL ADD MOVEMENT -->
        <div
            v-if="isAddModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        >
            <div
                class="bg-white rounded-2xl w-full max-w-2xl shadow-xl flex flex-col overflow-hidden animate-in fade-in zoom-in duration-200"
                style="max-height: calc(100vh - 2rem)"
            >
                <div
                    class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50 flex-shrink-0"
                >
                    <h3 class="font-bold text-lg text-gray-900">
                        Buat Pergerakan Stok Baru
                    </h3>
                    <button
                        @click="closeAddModal"
                        class="text-gray-400 hover:text-red-500 transition-colors"
                    >
                        <svg
                            class="w-6 h-6"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"
                            ></path>
                        </svg>
                    </button>
                </div>

                <form
                    @submit.prevent="submitForm"
                    class="flex flex-col overflow-hidden"
                >
                    <div class="p-6 overflow-y-auto flex-1 scrollbar-thin">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >Tipe Pergerakan
                                    <span class="text-red-500">*</span></label
                                >
                                <select
                                    v-model="form.type"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                >
                                    <option value="out">
                                        Stock Out (Pinjam / Keluar)
                                    </option>
                                    <option value="in">
                                        Stock In (Kembalikan / Masuk)
                                    </option>
                                </select>
                                <div
                                    v-if="form.errors.type"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.type }}
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >Tanggal & Waktu
                                    <span class="text-red-500">*</span></label
                                >
                                <input
                                    v-model="form.date"
                                    type="datetime-local"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                    required
                                />
                                <div
                                    v-if="form.errors.date"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.date }}
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >PIC (Penanggung Jawab)
                                    <span class="text-red-500">*</span></label
                                >
                                <input
                                    v-model="form.pic_name"
                                    type="text"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                    placeholder="Nama PIC..."
                                    required
                                />
                                <div
                                    v-if="form.errors.pic_name"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.pic_name }}
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >Nomor Kontrak
                                    <span class="text-gray-400 font-normal ml-1"
                                        >(opsional)</span
                                    ></label
                                >
                                <input
                                    v-model="form.contract_number"
                                    type="text"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                    placeholder="Contoh: KTR/2026/01 atau No. SPK/PO..."
                                />
                                <div
                                    v-if="form.errors.contract_number"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.contract_number }}
                                </div>
                            </div>

                            <template v-if="form.type === 'in'">
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-gray-700 mb-1"
                                    >
                                        Area Penempatan Penerimaan
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <select
                                        v-model="selectedPlacement"
                                        @change="onPlacementChange"
                                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                        required
                                    >
                                        <option value="" disabled>
                                            Pilih Area Penempatan...
                                        </option>
                                        <option
                                            v-for="area in availablePlacements"
                                            :key="area"
                                            :value="area"
                                        >
                                            {{ area }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label
                                        class="block text-xs font-semibold text-gray-700 mb-1"
                                    >
                                        Gudang Penerimaan
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <select
                                        v-model="form.location_id"
                                        :disabled="!selectedPlacement"
                                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81] disabled:bg-gray-50 disabled:text-gray-400"
                                        required
                                    >
                                        <option value="" disabled>
                                            {{ selectedPlacement ? "Pilih Gudang..." : "Pilih Area Penempatan dulu" }}
                                        </option>
                                        <option
                                            v-for="loc in filteredLocationsByPlacement"
                                            :key="loc.id"
                                            :value="loc.id"
                                        >
                                            {{ loc.name }}
                                        </option>
                                    </select>
                                    <div
                                        v-if="form.errors.location_id"
                                        class="text-red-500 text-xs mt-1"
                                    >
                                        {{ form.errors.location_id }}
                                    </div>
                                </div>
                            </template>

                            <div v-else>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                >
                                    Lokasi Tujuan
                                    <span v-if="!isTransferLocationFilled" class="text-red-500">*</span>
                                    <span v-else class="text-gray-400 font-normal ml-1">(nonaktif)</span>
                                </label>
                                <input
                                    type="text"
                                    v-model="form.destination"
                                    :disabled="isTransferLocationFilled"
                                    :required="!isTransferLocationFilled"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81] disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed"
                                    :placeholder="isTransferLocationFilled ? 'Dinonaktifkan karena Lokasi Pemindahan dipilih' : 'Dipinjam ke lokasi mana...'"
                                />
                                <div
                                    v-if="form.errors.destination"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.destination }}
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >Quantity (Jumlah Unit)
                                    <span class="text-red-500">*</span></label
                                >
                                <input
                                    v-model.number="form.quantity"
                                    type="number"
                                    min="1"
                                    :max="maxAllowedQuantity ?? undefined"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                    placeholder="1"
                                    required
                                />
                                <div
                                    v-if="quantityExceedsLimit"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    Maksimal {{ maxAllowedQuantity }} unit ({{
                                        form.type === "in"
                                            ? "sedang dipinjam"
                                            : "stok tersedia"
                                    }}).
                                </div>
                                <div
                                    v-else-if="maxAllowedQuantity !== null"
                                    class="text-[11px] text-gray-400 mt-1"
                                >
                                    Maks. {{ maxAllowedQuantity }} unit ({{
                                        form.type === "in"
                                            ? "sedang dipinjam"
                                            : "stok tersedia"
                                    }})
                                </div>
                                <div
                                    v-if="form.errors.quantity"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.quantity }}
                                </div>
                            </div>

                            <!-- Container Lokasi Pemindahan (Stock Out, opsional & mutually exclusive with Lokasi Tujuan) -->
                            <div
                                v-if="form.type === 'out'"
                                :class="[
                                    'md:col-span-2 rounded-xl border p-4 transition-all',
                                    isDestinationFilled
                                        ? 'bg-gray-100/80 border-gray-200 opacity-60 cursor-not-allowed'
                                        : isTransferLocationFilled
                                            ? 'bg-indigo-50/40 border-indigo-200'
                                            : 'bg-gray-50/70 border-gray-200',
                                ]"
                            >
                                <div class="flex items-start justify-between gap-3 mb-3">
                                    <div>
                                        <div class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                                            Lokasi Pemindahan
                                            <span class="text-gray-400 font-normal">(opsional)</span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 mt-0.5">
                                            {{
                                                isDestinationFilled
                                                    ? "Dinonaktifkan karena Lokasi Tujuan sudah diisi."
                                                    : "Pilih Area Penempatan dan Lokasi Gudang jika barang dipindahkan ke gudang lain. Mengisi bagian ini menonaktifkan Lokasi Tujuan."
                                            }}
                                        </p>
                                    </div>
                                    <button
                                        v-if="isTransferLocationFilled && !isDestinationFilled"
                                        type="button"
                                        @click="clearTransferLocation"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-md transition-colors flex-shrink-0"
                                    >
                                        Reset
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                                            Area Penempatan
                                        </label>
                                        <select
                                            v-model="selectedPlacement"
                                            @change="onPlacementChange"
                                            :disabled="isDestinationFilled"
                                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:ring-[#312e81] focus:border-[#312e81] disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed"
                                        >
                                            <option value="">
                                                Pilih Area Penempatan...
                                            </option>
                                            <option
                                                v-for="area in availablePlacements"
                                                :key="area"
                                                :value="area"
                                            >
                                                {{ area }}
                                            </option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                                            Lokasi Gudang
                                        </label>
                                        <select
                                            v-model="form.location_id"
                                            :disabled="isDestinationFilled || !selectedPlacement"
                                            :required="selectedPlacement !== '' && !isDestinationFilled"
                                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:ring-[#312e81] focus:border-[#312e81] disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed"
                                        >
                                            <option value="" disabled>
                                                {{ selectedPlacement ? "Pilih Lokasi Gudang..." : "Pilih Area Penempatan dulu" }}
                                            </option>
                                            <option
                                                v-for="loc in filteredLocationsByPlacement"
                                                :key="loc.id"
                                                :value="loc.id"
                                            >
                                                {{ loc.name }}
                                            </option>
                                        </select>
                                        <div
                                            v-if="form.errors.location_id"
                                            class="text-red-500 text-xs mt-1"
                                        >
                                            {{ form.errors.location_id }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.type === 'in'">
                                <label
                                    class="block text-xs font-semibold text-gray-700 mb-1"
                                    >Kondisi Barang Terkini
                                    <span class="text-red-500">*</span></label
                                >
                                <select
                                    v-model="form.condition"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih Kondisi...
                                    </option>
                                    <option value="Normal">Normal</option>
                                    <option value="Perbaikan">
                                        Perbaikan (Repair)
                                    </option>
                                    <option value="Rusak">Rusak</option>
                                </select>
                                <div
                                    v-if="form.errors.condition"
                                    class="text-red-500 text-xs mt-1"
                                >
                                    {{ form.errors.condition }}
                                </div>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label
                                class="block text-xs font-semibold text-gray-700 mb-2"
                            >
                                Pilih Barang ({{
                                    form.spare_part_ids.length
                                }}
                                Dipilih) <span class="text-red-500">*</span>
                            </label>
                            <div class="flex gap-2 mb-2">
                                <input
                                    v-model="searchItem"
                                    type="text"
                                    placeholder="Cari nama, SN, atau tipe..."
                                    class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                />
                                <select
                                    v-model="searchCategory"
                                    class="w-1/3 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                >
                                    <option value="">Semua Kategori</option>
                                    <option
                                        v-for="cat in availableCategories"
                                        :key="cat.id"
                                        :value="cat.id"
                                    >
                                        {{ cat.name }}
                                    </option>
                                </select>
                            </div>

                            <div
                                class="border border-gray-200 rounded-lg h-48 overflow-y-auto bg-gray-50/50 p-2 space-y-1 scrollbar-thin"
                            >
                                <label
                                    v-for="item in stockItems"
                                    :key="item.id"
                                    class="flex items-start gap-3 p-2 hover:bg-white rounded border border-transparent hover:border-gray-200 cursor-pointer transition-colors"
                                >
                                    <input
                                        type="checkbox"
                                        :value="item.id"
                                        v-model="form.spare_part_ids"
                                        @change="rememberSelection(item, $event.target.checked)"
                                        class="mt-1 text-[#312e81] rounded focus:ring-[#312e81]"
                                    />
                                    <div class="flex-1">
                                        <div
                                            class="text-sm font-bold text-gray-800 flex items-center justify-between"
                                        >
                                            <span
                                                >{{ item.brand }} -
                                                {{ item.type }}</span
                                            >
                                            <span
                                                v-if="item.condition"
                                                :class="[
                                                    'px-2 py-0.5 rounded text-[10px] font-bold uppercase',
                                                    item.condition === 'Normal'
                                                        ? 'bg-green-100 text-green-700'
                                                        : item.condition ===
                                                            'Rusak'
                                                          ? 'bg-red-100 text-red-700'
                                                          : 'bg-yellow-100 text-yellow-700',
                                                ]"
                                                >{{ item.condition }}</span
                                            >
                                        </div>
                                        <div class="text-xs text-gray-500 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                            <span>
                                                SN: {{ item.serial_number || "N/A" }} | INV: {{ item.inventory_number || "N/A" }}
                                                <span v-if="item.category">| {{ item.category.name }}</span>
                                            </span>
                                            <span
                                                :class="[
                                                    'px-1.5 py-0.5 rounded text-[10px] font-bold',
                                                    form.type === 'in'
                                                        ? 'bg-amber-50 text-amber-700 border border-amber-200/70'
                                                        : 'bg-indigo-50 text-[#312e81] border border-indigo-200/70',
                                                ]"
                                            >
                                                {{
                                                    form.type === "in"
                                                        ? `Dipinjam: ${item.borrowed_quantity} Unit`
                                                        : `Tersedia: ${item.available_quantity} Unit`
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </label>
                                <div
                                    v-if="stockItemsLoading || stockItemsError || stockItems.length === 0"
                                    class="text-center text-xs text-gray-400 py-5 px-3"
                                >
                                    <template v-if="stockItemsLoading">Memuat barang...</template>
                                    <button v-else-if="stockItemsError" type="button" class="text-indigo-700 underline" @click="loadStockItems()">Gagal memuat barang. Coba lagi.</button>
                                    <template v-else-if="searchItem || searchCategory">
                                        Barang tidak ditemukan untuk pencarian saat ini.
                                    </template>
                                    <template v-else-if="form.type === 'in'">
                                        Tidak ada barang yang sedang dipinjam. Stock In hanya dapat dilakukan untuk mengembalikan barang yang sudah di-Stock Out.
                                    </template>
                                    <template v-else>
                                        Tidak ada barang dengan stok tersedia untuk dipinjam. Tambahkan stok barang terlebih dahulu di menu Inventaris.
                                    </template>
                                </div>
                            </div>
                            <div v-if="previousStockCursor || nextStockCursor" class="flex justify-end gap-3 mt-2 text-xs">
                                <button type="button" :disabled="!previousStockCursor || stockItemsLoading" class="font-semibold text-indigo-700 disabled:text-gray-400" @click="loadStockItems(previousStockCursor)">Sebelumnya</button>
                                <button type="button" :disabled="!nextStockCursor || stockItemsLoading" class="font-semibold text-indigo-700 disabled:text-gray-400" @click="loadStockItems(nextStockCursor)">Berikutnya</button>
                            </div>
                            <div
                                v-if="form.errors.spare_part_ids"
                                class="text-red-500 text-xs mt-1"
                            >
                                {{ form.errors.spare_part_ids }}
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 mb-1"
                                >Catatan</label
                            >
                            <textarea
                                v-model="form.notes"
                                rows="2"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                placeholder="Tambahkan catatan..."
                            ></textarea>
                        </div>
                    </div>

                    <div
                        class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3 flex-shrink-0"
                    >
                        <button
                            type="button"
                            @click="closeAddModal"
                            class="px-5 py-2.5 text-sm font-semibold text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="
                                form.processing ||
                                form.spare_part_ids.length === 0 ||
                                quantityExceedsLimit
                            "
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-[#1e1b4b] hover:bg-[#312e81] disabled:opacity-50 rounded-lg transition-colors flex items-center justify-center min-w-[120px]"
                        >
                            <span
                                v-if="form.processing"
                                class="w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin mr-2"
                            ></span>
                            Simpan Pergerakan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL VIEW DETAILS (MODERN) -->
        <div
            v-if="isDetailsModalOpen"
            @click.self="isDetailsModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto"
        >
            <div
                class="bg-white rounded-2xl w-full max-w-3xl shadow-2xl overflow-hidden border border-gray-100 my-8 flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200"
            >
                <!-- Modal Header -->
                <div
                    class="px-6 py-5 bg-[#1e1b4b] text-white flex justify-between items-center gap-4 flex-shrink-0"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div
                            :class="[
                                'p-2.5 rounded-xl flex-shrink-0',
                                txSummary?.type === 'out'
                                    ? 'bg-amber-500/20 text-amber-300'
                                    : 'bg-emerald-500/20 text-emerald-300',
                            ]"
                        >
                            <ArrowUpRight
                                v-if="txSummary?.type === 'out'"
                                class="w-6 h-6"
                            />
                            <ArrowDownLeft v-else class="w-6 h-6" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="font-bold text-lg text-white leading-tight">
                                    Detail Transaksi Stok
                                </h3>
                                <span
                                    v-if="txSummary"
                                    :class="[
                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wide uppercase',
                                        txSummary.type === 'in'
                                            ? 'bg-emerald-400/20 text-emerald-200 border border-emerald-400/30'
                                            : 'bg-amber-400/20 text-amber-200 border border-amber-400/30',
                                    ]"
                                >
                                    {{ txSummary.type === 'in' ? 'Stock In (Masuk)' : 'Stock Out (Keluar)' }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-xs text-indigo-200">
                                <span>ID Transaksi</span>
                                <span class="font-mono break-all">
                                    {{ currentTransactionId }}
                                </span>
                                <button
                                    type="button"
                                    @click="copyTransactionId"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white/10 hover:bg-white/20 text-[11px] font-medium text-indigo-100 transition-colors"
                                    title="Salin ID Transaksi"
                                >
                                    <Copy class="w-3 h-3" />
                                    Salin
                                </button>
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="isDetailsModalOpen = false"
                        class="p-1.5 rounded-lg text-indigo-200 hover:text-white hover:bg-white/10 transition-colors flex-shrink-0"
                    >
                        <X class="w-6 h-6" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 overflow-y-auto flex-1 space-y-5 scrollbar-thin">
                    <div
                        v-if="loadingDetails"
                        class="flex flex-col items-center justify-center py-12 gap-3"
                    >
                        <span
                            class="w-9 h-9 border-4 border-[#312e81]/20 border-t-[#312e81] rounded-full animate-spin"
                        ></span>
                        <p class="text-xs font-medium text-gray-500">
                            Memuat rincian transaksi...
                        </p>
                    </div>

                    <div
                        v-else-if="!txSummary"
                        class="py-10 text-center text-sm text-gray-400"
                    >
                        Data detail transaksi tidak ditemukan.
                    </div>

                    <template v-else>
                        <!-- Metadata Cards Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div class="bg-gray-50/80 border border-gray-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">
                                    <Calendar class="w-3.5 h-3.5 text-indigo-500" />
                                    Tanggal & Waktu
                                </div>
                                <div class="text-sm font-bold text-gray-900">
                                    {{ formatDate(txSummary.date) }}
                                </div>
                            </div>

                            <div class="bg-gray-50/80 border border-gray-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">
                                    <User class="w-3.5 h-3.5 text-indigo-500" />
                                    PIC Penanggung Jawab
                                </div>
                                <div class="text-sm font-bold text-gray-900 truncate" :title="txSummary.pic_name">
                                    {{ txSummary.pic_name || "-" }}
                                </div>
                            </div>

                            <div class="bg-gray-50/80 border border-gray-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">
                                    <FileText class="w-3.5 h-3.5 text-indigo-500" />
                                    Nomor Kontrak
                                </div>
                                <div class="text-sm font-bold font-mono text-gray-800 truncate">
                                    {{
                                        txSummary.contract_number ||
                                        (txSummary.reference !== "N/A" ? txSummary.reference : null) ||
                                        "-"
                                    }}
                                </div>
                            </div>

                            <template v-if="txSummary.type === 'in' || txSummary.location">
                                <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                    <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-indigo-600/80 mb-1">
                                        <MapPin class="w-3.5 h-3.5 text-indigo-600" />
                                        {{ txSummary.type === 'in' ? 'Area Penempatan' : 'Area Pemindahan' }}
                                    </div>
                                    <div class="text-sm font-bold text-[#1e1b4b] truncate">
                                        {{ txSummary.location?.placement || "Belum Ditempatkan" }}
                                    </div>
                                </div>

                                <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                    <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-indigo-600/80 mb-1">
                                        <Warehouse class="w-3.5 h-3.5 text-indigo-600" />
                                        {{ txSummary.type === 'in' ? 'Gudang Penerimaan' : 'Gudang Pemindahan' }}
                                    </div>
                                    <div class="text-sm font-bold text-[#1e1b4b] truncate">
                                        {{ txSummary.location?.name || "-" }}
                                    </div>
                                </div>
                            </template>

                            <div v-else class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-indigo-600/80 mb-1">
                                    <MapPin class="w-3.5 h-3.5 text-indigo-600" />
                                    Lokasi Tujuan
                                </div>
                                <div class="text-sm font-bold text-[#1e1b4b] truncate">
                                    {{ txSummary.destination || "-" }}
                                </div>
                            </div>

                            <div class="bg-gray-50/80 border border-gray-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">
                                    <ShieldCheck class="w-3.5 h-3.5 text-indigo-500" />
                                    Kondisi Barang
                                </div>
                                <div class="mt-0.5">
                                    <span
                                        v-if="txSummary.condition"
                                        :class="getConditionBadgeClass(txSummary.condition)"
                                    >
                                        {{ txSummary.condition }}
                                    </span>
                                    <span v-else class="text-sm font-bold text-gray-500">-</span>
                                </div>
                            </div>

                            <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-indigo-600/80 mb-1">
                                    <Package class="w-3.5 h-3.5 text-indigo-600" />
                                    Ringkasan Jumlah
                                </div>
                                <div class="text-sm font-bold text-[#1e1b4b]">
                                    {{ transactionDetails.length }} Jenis
                                    <span class="text-indigo-400 mx-1">&bull;</span>
                                    <span :class="txSummary.type === 'in' ? 'text-emerald-700' : 'text-amber-700'">
                                        {{ txSummary.type === 'in' ? '+' : '-' }}{{ totalTransactionUnits }} Unit
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Notes Section -->
                        <div class="bg-gray-50 border border-gray-200/70 rounded-xl p-4">
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">
                                <StickyNote class="w-3.5 h-3.5 text-indigo-500" />
                                Catatan Transaksi
                            </div>
                            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                                {{ txSummary.notes || "Tidak ada catatan tambahan untuk transaksi ini." }}
                            </p>
                        </div>

                        <!-- Item List Table -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                                    Daftar Barang Terkait
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#edeef9] text-[#312e81]">
                                        {{ transactionDetails.length }} Item
                                    </span>
                                </h4>
                            </div>
                            <div class="border border-gray-200 rounded-xl overflow-hidden">
                                <div class="overflow-x-auto max-h-64 overflow-y-auto scrollbar-thin">
                                    <table class="w-full text-left text-sm min-w-[600px]">
                                        <thead class="bg-[#edeef9] text-[#1e1b4b] text-[11px] font-bold uppercase tracking-wider sticky top-0 z-10">
                                            <tr>
                                                <th class="px-4 py-3 w-12 text-center border-b border-indigo-100">No</th>
                                                <th class="px-4 py-3 border-b border-indigo-100">Barang (Merk & Tipe)</th>
                                                <th class="px-4 py-3 border-b border-indigo-100">Kategori</th>
                                                <th class="px-4 py-3 border-b border-indigo-100">SN / No. Inventaris</th>
                                                <th class="px-4 py-3 border-b border-indigo-100 text-center">Kondisi</th>
                                                <th class="px-4 py-3 border-b border-indigo-100 text-right">Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            <tr
                                                v-for="(det, idx) in transactionDetails"
                                                :key="det.id"
                                                class="hover:bg-gray-50/80 transition-colors"
                                            >
                                                <td class="px-4 py-3 text-center text-xs font-medium text-gray-400">
                                                    {{ idx + 1 }}
                                                </td>
                                                <td class="px-4 py-3 font-semibold text-gray-900">
                                                    {{ det.spare_part?.brand || "-" }}
                                                    <span v-if="det.spare_part?.type" class="font-normal text-gray-500">
                                                        - {{ det.spare_part.type }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                                        {{ det.spare_part?.category?.name || "-" }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-xs font-mono text-gray-600">
                                                    <div>SN: {{ det.spare_part?.serial_number || "-" }}</div>
                                                    <div class="text-gray-400">INV: {{ det.spare_part?.inventory_number || "-" }}</div>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <span
                                                        v-if="det.condition || det.spare_part?.condition"
                                                        :class="getConditionBadgeClass(det.condition || det.spare_part?.condition)"
                                                    >
                                                        {{ det.condition || det.spare_part?.condition }}
                                                    </span>
                                                    <span v-else class="text-xs text-gray-400">-</span>
                                                </td>
                                                <td class="px-4 py-3 text-right font-bold whitespace-nowrap">
                                                    <span
                                                        :class="[
                                                            'inline-flex items-center px-2 py-0.5 rounded-md text-xs',
                                                            det.type === 'in'
                                                                ? 'bg-emerald-50 text-emerald-700'
                                                                : 'bg-amber-50 text-amber-700',
                                                        ]"
                                                    >
                                                        {{ det.type === 'in' ? '+' : '-' }}{{ det.quantity || 1 }} Unit
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div
                    class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3 flex-shrink-0"
                >
                    <div class="text-xs text-gray-500" v-if="txSummary">
                        Total {{ transactionDetails.length }} item ({{ totalTransactionUnits }} unit) tercatat pada transaksi ini.
                    </div>
                    <div v-else></div>
                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                        <button
                            type="button"
                            @click="isDetailsModalOpen = false"
                            class="px-5 py-2 text-sm font-semibold text-white bg-[#1e1b4b] hover:bg-[#312e81] rounded-lg transition-colors"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<script setup>
import { Head, useForm, router, Link } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { ref, watch, computed, onMounted } from "vue";
import Swal from "sweetalert2";
import {
    ArrowDownLeft,
    ArrowUpRight,
    Calendar,
    Copy,
    FileText,
    MapPin,
    Package,
    ShieldCheck,
    StickyNote,
    User,
    Warehouse,
    X,
} from "@lucide/vue";

const props = defineProps({
    movements: Object,
    summary: Object,
    categories: Array,
    locations: Array,
    filters: Object,
});

const params = ref({
    search: props.filters?.search || "",
    type: props.filters?.type || "",
    date_start: props.filters?.date_start || "",
    date_end: props.filters?.date_end || "",
});

const periodLabel = computed(() => {
    if (params.value.date_start && params.value.date_end) {
        return `${formatDate(params.value.date_start)} - ${formatDate(params.value.date_end)}`;
    } else if (params.value.date_start) {
        return `Mulai ${formatDate(params.value.date_start)}`;
    } else if (params.value.date_end) {
        return `Sampai ${formatDate(params.value.date_end)}`;
    }
    return "Semua Waktu";
});

// Custom simple debounce
let timeout = null;
const debounce = (fn, delay) => {
    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            fn(...args);
        }, delay);
    };
};

watch(
    params,
    debounce(() => {
        const queryParams = {};
        for (const key in params.value) {
            if (params.value[key] !== "" && params.value[key] !== null) {
                queryParams[key] = params.value[key];
            }
        }

        router.get("/stock-movement", queryParams, {
            preserveState: true,
            replace: true,
            preserveScroll: true,
            only: ["movements", "summary", "filters"],
        });
    }, 300),
    { deep: true },
);

const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("action") === "add") {
        isAddModalOpen.value = true;
        window.history.replaceState(
            {},
            document.title,
            window.location.pathname,
        );
    }
});

const formatDate = (dateString) => {
    if (!dateString) return "-";
    const date = new Date(dateString);
    return date.toLocaleDateString("id-ID", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const getPercentage = (count) => {
    const total = props.summary.in + props.summary.out;
    if (total === 0) return 0;
    return Math.round((count / total) * 100);
};

// Form Logic
const isAddModalOpen = ref(false);
const searchItem = ref("");
const searchCategory = ref("");
const selectedPlacement = ref("");
const stockItems = ref([]);
const previousStockCursor = ref(null);
const nextStockCursor = ref(null);
const stockItemsLoading = ref(false);
const stockItemsError = ref(false);
const selectedItems = ref({});
let stockItemsRequest;

const UNASSIGNED_PLACEMENT_LABEL = "Belum Ditempatkan";

const getLocationPlacementLabel = (loc) => {
    return loc?.placement && loc.placement.trim() !== ""
        ? loc.placement.trim()
        : UNASSIGNED_PLACEMENT_LABEL;
};

const availablePlacements = computed(() => {
    if (!props.locations) return [];
    return [...new Set(props.locations.map((loc) => getLocationPlacementLabel(loc)))];
});

const filteredLocationsByPlacement = computed(() => {
    if (!selectedPlacement.value || !props.locations) return [];
    return props.locations.filter(
        (loc) => getLocationPlacementLabel(loc) === selectedPlacement.value,
    );
});

const onPlacementChange = () => {
    const stillValid = filteredLocationsByPlacement.value.some(
        (loc) => String(loc.id) === String(form.location_id),
    );
    if (!stillValid) {
        form.location_id = "";
    }
};

const isDestinationFilled = computed(() => {
    return form.type === "out" && form.destination.trim() !== "";
});

const isTransferLocationFilled = computed(() => {
    return (
        form.type === "out" &&
        (selectedPlacement.value !== "" ||
            (form.location_id !== "" && form.location_id !== null))
    );
});

const clearTransferLocation = () => {
    selectedPlacement.value = "";
    form.location_id = "";
};

const availableCategories = computed(() => props.categories ?? []);

const form = useForm({
    type: "out",
    date: new Date().toISOString().slice(0, 16),
    pic_name: "",
    contract_number: "",
    quantity: 1,
    condition: "",
    location_id: "",
    destination: "",
    notes: "",
    spare_part_ids: [],
});

watch(
    () => form.type,
    (newType) => {
        selectedPlacement.value = "";
        form.location_id = "";
        form.destination = "";
        form.spare_part_ids = [];
        selectedItems.value = {};
        form.clearErrors();
        if (newType === "out") {
            form.condition = "";
        }
    },
);

const maxAllowedQuantity = computed(() => {
    const selected = form.spare_part_ids.map((id) => selectedItems.value[id]).filter(Boolean);
    if (!selected.length) return null;
    const limits = selected.map((sp) =>
        form.type === "in"
            ? Number(sp.borrowed_quantity || 0)
            : Number(sp.available_quantity || 0),
    );
    return Math.min(...limits);
});

const quantityExceedsLimit = computed(() => {
    return (
        maxAllowedQuantity.value !== null &&
        Number(form.quantity || 0) > maxAllowedQuantity.value
    );
});

const rememberSelection = (item, checked) => {
    if (checked) {
        selectedItems.value[item.id] = item;
    } else {
        delete selectedItems.value[item.id];
    }
};

const loadStockItems = async (cursor = null) => {
    stockItemsRequest?.abort();
    const request = new AbortController();
    stockItemsRequest = request;
    const query = new URLSearchParams({ type: form.type });
    if (searchItem.value.trim()) query.set("search", searchItem.value.trim());
    if (searchCategory.value) query.set("category_id", searchCategory.value);
    if (cursor) query.set("cursor", cursor);

    stockItemsLoading.value = true;
    stockItemsError.value = false;
    stockItems.value = [];
    previousStockCursor.value = null;
    nextStockCursor.value = null;
    try {
        const response = await fetch(`/api/stock-items?${query}`, {
            signal: request.signal,
            headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error("Gagal memuat barang");
        const page = await response.json();
        if (request.signal.aborted) return;
        stockItems.value = page.data;
        previousStockCursor.value = page.prev_cursor;
        nextStockCursor.value = page.next_cursor;
        for (const item of page.data) {
            if (selectedItems.value[item.id]) selectedItems.value[item.id] = item;
        }
    } catch {
        if (!request.signal.aborted) stockItemsError.value = true;
    } finally {
        if (!request.signal.aborted) stockItemsLoading.value = false;
    }
};

watch([isAddModalOpen, searchItem, searchCategory, () => form.type], ([open], _, onCleanup) => {
    stockItemsRequest?.abort();
    if (!open) return;
    stockItemsLoading.value = true;
    stockItems.value = [];
    const timer = setTimeout(() => loadStockItems(), 250);
    onCleanup(() => {
        clearTimeout(timer);
        stockItemsRequest?.abort();
    });
});

const openAddModal = () => {
    form.reset();
    form.date = new Date().toISOString().slice(0, 16);
    form.contract_number = "";
    form.quantity = 1;
    selectedPlacement.value = "";
    searchItem.value = "";
    searchCategory.value = "";
    selectedItems.value = {};
    isAddModalOpen.value = true;
};

const closeAddModal = () => {
    isAddModalOpen.value = false;
};

const submitForm = () => {
    form.post("/stock-movement", {
        onSuccess: () => {
            closeAddModal();
            Toast.fire({
                icon: "success",
                title: "Pergerakan stok berhasil dicatat",
            });
        },
        preserveScroll: true,
    });
};

// View Details Logic
const isDetailsModalOpen = ref(false);
const currentTransactionId = ref("");
const transactionDetails = ref([]);
const loadingDetails = ref(false);

const txSummary = computed(() => transactionDetails.value[0] || null);

const totalTransactionUnits = computed(() => {
    return transactionDetails.value.reduce(
        (sum, det) => sum + (Number(det.quantity) || 1),
        0,
    );
});

const getConditionBadgeClass = (condition) => {
    if (condition === "Normal") {
        return "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100";
    }
    if (condition === "Perbaikan") {
        return "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-yellow-50 text-yellow-700 border border-yellow-100";
    }
    return "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-100";
};

const copyTransactionId = async () => {
    if (!currentTransactionId.value) return;
    try {
        await navigator.clipboard.writeText(currentTransactionId.value);
        Toast.fire({
            icon: "success",
            title: "ID Transaksi disalin",
        });
    } catch {
        Toast.fire({
            icon: "info",
            title: currentTransactionId.value,
        });
    }
};

const viewDetails = async (transaction_id) => {
    currentTransactionId.value = transaction_id;
    isDetailsModalOpen.value = true;
    loadingDetails.value = true;

    try {
        const response = await fetch("/api/stock-movement/" + transaction_id);
        const data = await response.json();
        transactionDetails.value = data;
    } catch (error) {
        console.error("Error fetching details", error);
        Toast.fire({
            icon: "error",
            title: "Gagal memuat detail transaksi",
        });
        isDetailsModalOpen.value = false;
    } finally {
        loadingDetails.value = false;
    }
};
</script>
