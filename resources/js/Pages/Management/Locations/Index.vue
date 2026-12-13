<template>
    <Head title="Manajemen Lokasi" />

    <DashboardLayout>
        <!-- Header Section -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-[28px] font-medium text-gray-800">Lokasi Gudang</h1>
                <p class="text-gray-400 text-sm mt-1">
                    Kelola titik penyimpanan dan lokasi penempatan gudang wilayah DAOP 5 Purwokerto.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    @click="openAddPlacementModal"
                    class="px-5 py-2.5 bg-[#1e1b4b] hover:bg-[#312e81] text-white text-sm font-medium rounded-lg shadow-sm transition-colors flex items-center gap-2"
                >
                    <MapPin class="w-4 h-4" />
                    Tambah Area Penempatan
                </button>
            </div>
        </div>

        <!-- Drag & Drop Guide Banner -->
        <div class="mb-6 bg-indigo-50/70 border border-indigo-100 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-indigo-900">
            <div class="flex items-center gap-2.5">
                <div class="p-1.5 bg-indigo-100 text-indigo-700 rounded-lg flex-shrink-0">
                    <GripVertical class="w-4 h-4" />
                </div>
                <span>
                    <strong>Drag &amp; Drop Aktif:</strong> Tarik kartu gudang untuk memindahkannya ke <strong>Lokasi Penempatan</strong> lain (misal: <em>DAOP 5 Purwokerto</em>) atau mengatur urutannya.
                </span>
            </div>
            <span v-if="isSavingOrder" class="inline-flex items-center gap-1.5 font-semibold text-indigo-700 flex-shrink-0">
                <span class="w-3.5 h-3.5 border-2 border-indigo-300 border-t-indigo-700 rounded-full animate-spin"></span>
                Menyimpan perubahan...
            </span>
        </div>

        <!-- Placement Zones & Locations Board -->
        <div v-if="placementGroups.length > 0" class="space-y-6">
            <section
                v-for="group in placementGroups"
                :key="group.key"
                @dragover.prevent="onZoneDragOver(group.key)"
                @dragleave="onZoneDragLeave($event, group.key)"
                @drop.prevent="onZoneDrop(group.key)"
                :class="[
                    'rounded-2xl p-5 border-2 transition-all duration-150',
                    dragOverZoneKey === group.key
                        ? 'border-dashed border-[#312e81] bg-indigo-50/50 shadow-inner'
                        : 'border-gray-100 bg-white/70 shadow-sm',
                ]"
            >
                <!-- Zone Header -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div
                            :class="[
                                'w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0',
                                group.placement
                                    ? 'bg-[#1e1b4b] text-white'
                                    : 'bg-gray-100 text-gray-500',
                            ]"
                        >
                            <MapPin class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-gray-900">
                                    {{ group.label }}
                                </h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#edeef9] text-[#312e81]">
                                    {{ group.items.length }} Gudang
                                </span>
                            </div>
                            <p class="text-xs text-gray-400">
                                {{ group.placement ? 'Area penempatan gudang' : 'Gudang yang belum memiliki lokasi penempatan' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            v-if="group.placement && group.items.length === 0"
                            @click="removeEmptyPlacement(group.placement)"
                            class="px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors"
                            title="Hapus area penempatan kosong"
                        >
                            Hapus Area
                        </button>
                        <button
                            @click="openAddModal(group.placement || '')"
                            class="px-3 py-1.5 text-xs font-semibold text-[#312e81] bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors flex items-center gap-1.5"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            Tambah Gudang di Sini
                        </button>
                    </div>
                </div>

                <!-- Locations Grid inside Zone -->
                <div
                    v-if="group.items.length > 0"
                    class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5"
                >
                    <div
                        v-for="location in group.items"
                        :key="location.id"
                        draggable="true"
                        @dragstart="onCardDragStart($event, location, group.key)"
                        @dragend="onCardDragEnd"
                        @dragover.prevent.stop="onCardDragOver(location.id, group.key)"
                        @drop.prevent.stop="onCardDrop(location.id, group.key)"
                        :class="[
                            'bg-white rounded-2xl p-5 shadow-sm border transition-all group flex flex-col justify-between cursor-grab active:cursor-grabbing select-none',
                            draggedLocationId === location.id
                                ? 'opacity-40 scale-[0.98] border-[#312e81] ring-2 ring-[#312e81]/30'
                                : dragOverCardId === location.id
                                    ? 'border-[#312e81] ring-2 ring-indigo-300 shadow-md'
                                    : 'border-gray-100 hover:shadow-md hover:border-indigo-100',
                        ]"
                    >
                        <div>
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center group-hover:scale-105 transition-transform">
                                        <Warehouse class="w-5 h-5" />
                                    </div>
                                    <div class="text-gray-300 group-hover:text-indigo-400 transition-colors" title="Tarik untuk memindahkan">
                                        <GripVertical class="w-4 h-4" />
                                    </div>
                                </div>
                                <span
                                    v-if="location.status === 'aktif'"
                                    class="inline-flex px-2 py-1 rounded bg-[#dcfce7] text-[#166534] text-[10px] font-bold tracking-wide uppercase"
                                >
                                    AKTIF
                                </span>
                                <span
                                    v-else
                                    class="inline-flex px-2 py-1 rounded bg-gray-100 text-gray-500 text-[10px] font-bold tracking-wide uppercase"
                                >
                                    NON-AKTIF
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-gray-900 mb-1.5">{{ location.name }}</h3>

                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-gray-50 border border-gray-100 text-[11px] font-semibold text-gray-600 mb-3">
                                <MapPin class="w-3 h-3 text-indigo-500 flex-shrink-0" />
                                <span class="truncate">{{ location.placement || 'Belum Ditempatkan' }}</span>
                            </div>

                            <p class="text-xs text-gray-400 mb-5 line-clamp-2 min-h-[32px]">
                                {{ location.description || 'Tidak ada deskripsi' }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="flex justify-between items-end pt-4 border-t border-gray-50">
                                <div>
                                    <div class="text-[11px] font-medium text-gray-400 mb-1">Total Item</div>
                                    <div class="text-sm font-bold text-gray-900">
                                        {{ location.spare_parts_count }}
                                        <span class="text-xs font-normal text-gray-400">Unit</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[11px] font-medium text-gray-400 mb-1">Kapasitas Terpakai</div>
                                    <div class="text-sm font-bold text-gray-900">
                                        {{ location.capacity ? Math.round((location.spare_parts_count / location.capacity) * 100) : 0 }}%
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-1">
                                <button
                                    @click="openEditModal(location)"
                                    class="px-3 py-1.5 text-xs font-semibold text-[#312e81] bg-indigo-50 hover:bg-indigo-100 rounded-md transition-colors"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteLocation(location)"
                                    class="px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-md transition-colors"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty Drop Target Placeholder -->
                <div
                    v-else
                    class="py-8 px-4 rounded-xl border-2 border-dashed border-gray-200 bg-gray-50/60 text-center text-xs text-gray-400"
                >
                    Belum ada gudang di area <strong>{{ group.label }}</strong>. Tarik kartu gudang ke sini atau klik <em>Tambah Gudang di Sini</em>.
                </div>
            </section>
        </div>

        <div v-else class="bg-white rounded-2xl border border-gray-100 py-14 px-6 text-center">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-3">
                <MapPin class="w-6 h-6" />
            </div>
            <h3 class="text-base font-bold text-gray-800 mb-1">Belum Ada Area Penempatan</h3>
            <p class="text-xs text-gray-400 mb-5 max-w-md mx-auto">
                Mulai dengan membuat area penempatan gudang terlebih dahulu (misal: <em>DAOP 5 Purwokerto</em>), lalu tambahkan gudang di dalamnya.
            </p>
            <button
                @click="openAddPlacementModal"
                class="px-5 py-2.5 bg-[#1e1b4b] hover:bg-[#312e81] text-white text-sm font-medium rounded-lg shadow-sm transition-colors inline-flex items-center gap-2"
            >
                <MapPin class="w-4 h-4" />
                Tambah Area Penempatan
            </button>
        </div>

        <!-- MODAL FORM LOKASI -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm overflow-y-auto">
            <div class="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden animate-in fade-in zoom-in duration-200 my-8">
                <div class="px-6 py-4 bg-[#1e1b4b] text-white flex justify-between items-center">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 bg-white/10 rounded-lg text-indigo-200">
                            <Warehouse class="w-5 h-5" />
                        </div>
                        <h3 class="font-bold text-lg">{{ isEditing ? 'Edit Lokasi Gudang' : 'Tambah Lokasi Baru' }}</h3>
                    </div>
                    <button @click="closeModal" class="p-1 rounded-lg text-indigo-200 hover:text-white hover:bg-white/10 transition-colors">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Nama Gudang / Lokasi <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                placeholder="Misal: Gudang Workshop"
                                required
                            >
                            <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Lokasi Penempatan Gudang <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.placement"
                                type="text"
                                list="placement-suggestions"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]"
                                placeholder="Misal: DAOP 5 Purwokerto"
                                required
                            >
                            <datalist id="placement-suggestions">
                                <option v-for="p in placementSuggestions" :key="p" :value="p" />
                            </datalist>
                            <p class="text-[11px] text-gray-400 mt-1">
                                Area penempatan tempat gudang ini berada.
                            </p>
                            <div v-if="form.errors.placement" class="text-red-500 text-xs mt-1">{{ form.errors.placement }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Status Lokasi</label>
                            <select v-model="form.status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]">
                                <option value="aktif">Aktif</option>
                                <option value="non-aktif">Non-Aktif</option>
                            </select>
                            <div v-if="form.errors.status" class="text-red-500 text-xs mt-1">{{ form.errors.status }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Kapasitas Maksimal (Opsional)</label>
                            <input v-model="form.capacity" type="number" min="0" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]" placeholder="Kosongkan jika tidak terbatas">
                            <div v-if="form.errors.capacity" class="text-red-500 text-xs mt-1">{{ form.errors.capacity }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi</label>
                            <textarea v-model="form.description" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-[#312e81] focus:border-[#312e81]" placeholder="Tambahkan deskripsi detail lokasi..."></textarea>
                            <div v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</div>
                        </div>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <button type="button" @click="closeModal" class="px-5 py-2.5 text-sm font-semibold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-5 py-2.5 text-sm font-semibold text-white bg-[#1e1b4b] hover:bg-[#312e81] rounded-lg transition-colors flex items-center justify-center min-w-[120px]">
                            <span v-if="form.processing" class="w-4 h-4 border-2 border-white/20 border-t-white rounded-full animate-spin mr-2"></span>
                            {{ isEditing ? 'Simpan Perubahan' : 'Tambah Lokasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>

<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import { ref, computed, watch } from 'vue';
import Swal from 'sweetalert2';
import { GripVertical, MapPin, Plus, Warehouse, X } from '@lucide/vue';

const props = defineProps({
    locations: {
        type: Array,
        default: () => [],
    },
    placements: {
        type: Array,
        default: () => [],
    },
});

const UNASSIGNED_KEY = '__unassigned__';

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

const CUSTOM_PLACEMENTS_STORAGE_KEY = 'inventory_custom_placements';

const loadStoredPlacements = () => {
    try {
        const raw = localStorage.getItem(CUSTOM_PLACEMENTS_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed.filter((p) => typeof p === 'string' && p.trim() !== '') : [];
    } catch {
        return [];
    }
};

// Local reactive copy for smooth optimistic drag-and-drop
const localLocations = ref([...props.locations]);
const customPlacements = ref(loadStoredPlacements());
const isSavingOrder = ref(false);

watch(
    customPlacements,
    (val) => {
        try {
            localStorage.setItem(CUSTOM_PLACEMENTS_STORAGE_KEY, JSON.stringify(val));
        } catch {
            // ignore storage errors
        }
    },
    { deep: true },
);

watch(
    () => props.locations,
    (newVal) => {
        localLocations.value = [...newVal];
    },
    { deep: true },
);

const defaultPlacementPresets = [
    'DAOP 5 Purwokerto',
    'Stasiun Purwokerto',
    'Stasiun Kroya',
    'Stasiun Kutoarjo',
    'Stasiun Cilacap',
    'Stasiun Kebumen',
];

const placementSuggestions = computed(() => {
    const fromLocations = localLocations.value
        .map((l) => (l.placement ? l.placement.trim() : ''))
        .filter(Boolean);
    return [...new Set([...fromLocations, ...props.placements, ...customPlacements.value, ...defaultPlacementPresets])];
});

const placementGroups = computed(() => {
    const groupsMap = new Map();

    // Ensure custom empty zones stay visible so user can drop into them
    for (const custom of customPlacements.value) {
        if (!groupsMap.has(custom)) {
            groupsMap.set(custom, {
                key: custom,
                placement: custom,
                label: custom,
                items: [],
            });
        }
    }

    for (const loc of localLocations.value) {
        const cleanPlacement = loc.placement && loc.placement.trim() !== '' ? loc.placement.trim() : null;
        const key = cleanPlacement || UNASSIGNED_KEY;
        if (!groupsMap.has(key)) {
            groupsMap.set(key, {
                key,
                placement: cleanPlacement,
                label: cleanPlacement || 'Belum Ditempatkan',
                items: [],
            });
        }
        groupsMap.get(key).items.push(loc);
    }

    // Keep assigned zones first, unassigned at the bottom
    const result = [];
    for (const [key, val] of groupsMap.entries()) {
        if (key !== UNASSIGNED_KEY) {
            result.push(val);
        }
    }
    if (groupsMap.has(UNASSIGNED_KEY)) {
        result.push(groupsMap.get(UNASSIGNED_KEY));
    }
    return result;
});

// Drag and Drop State
const draggedLocationId = ref(null);
const sourceZoneKey = ref(null);
const dragOverZoneKey = ref(null);
const dragOverCardId = ref(null);

const onCardDragStart = (event, location, zoneKey) => {
    draggedLocationId.value = location.id;
    sourceZoneKey.value = zoneKey;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(location.id));
    }
};

const onCardDragEnd = () => {
    draggedLocationId.value = null;
    sourceZoneKey.value = null;
    dragOverZoneKey.value = null;
    dragOverCardId.value = null;
};

const onZoneDragOver = (zoneKey) => {
    dragOverZoneKey.value = zoneKey;
};

const onZoneDragLeave = (event, zoneKey) => {
    if (event.currentTarget && !event.currentTarget.contains(event.relatedTarget)) {
        if (dragOverZoneKey.value === zoneKey) {
            dragOverZoneKey.value = null;
        }
    }
};

const onCardDragOver = (targetLocationId, zoneKey) => {
    if (draggedLocationId.value !== targetLocationId) {
        dragOverCardId.value = targetLocationId;
    }
    dragOverZoneKey.value = zoneKey;
};

const commitDragAndDrop = (targetZoneKey, targetCardId = null) => {
    const movedId = draggedLocationId.value;
    if (!movedId) return;

    const movedIndex = localLocations.value.findIndex((l) => l.id === movedId);
    if (movedIndex === -1) return;

    const targetPlacement = targetZoneKey === UNASSIGNED_KEY ? null : targetZoneKey;
    const movedItem = { ...localLocations.value[movedIndex], placement: targetPlacement };

    // Remove moved item from list
    const remaining = localLocations.value.filter((l) => l.id !== movedId);

    if (targetCardId && targetCardId !== movedId) {
        const insertIndex = remaining.findIndex((l) => l.id === targetCardId);
        if (insertIndex !== -1) {
            remaining.splice(insertIndex, 0, movedItem);
        } else {
            remaining.push(movedItem);
        }
    } else {
        remaining.push(movedItem);
    }

    localLocations.value = remaining;

    // Build ordered groups payload
    const groupsPayload = placementGroups.value.map((g) => ({
        placement: g.placement,
        location_ids: g.items.map((item) => item.id),
    }));

    const changedPlacement = sourceZoneKey.value !== targetZoneKey;
    onCardDragEnd();

    isSavingOrder.value = true;
    router.patch(
        '/management/locations/reorder',
        {
            moved_id: movedId,
            groups: groupsPayload,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                Toast.fire({
                    icon: 'success',
                    title: changedPlacement
                        ? `Dipindahkan ke ${targetPlacement || 'Belum Ditempatkan'}`
                        : 'Urutan lokasi diperbarui',
                });
            },
            onError: () => {
                localLocations.value = [...props.locations];
                Toast.fire({
                    icon: 'error',
                    title: 'Gagal menyimpan perubahan lokasi',
                });
            },
            onFinish: () => {
                isSavingOrder.value = false;
            },
        },
    );
};

const onZoneDrop = (targetZoneKey) => {
    commitDragAndDrop(targetZoneKey, null);
};

const onCardDrop = (targetLocationId, targetZoneKey) => {
    commitDragAndDrop(targetZoneKey, targetLocationId);
};

const openAddPlacementModal = async () => {
    const { value: placementName } = await Swal.fire({
        title: 'Tambah Area Penempatan',
        input: 'text',
        inputLabel: 'Nama Lokasi Penempatan Gudang',
        inputPlaceholder: 'Contoh: DAOP 5 Purwokerto',
        showCancelButton: true,
        confirmButtonColor: '#1e1b4b',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Buat Area',
        cancelButtonText: 'Batal',
        inputValidator: (value) => {
            if (!value || !value.trim()) {
                return 'Nama lokasi penempatan wajib diisi!';
            }
        },
    });

    if (placementName && placementName.trim()) {
        const clean = placementName.trim();
        if (!customPlacements.value.includes(clean)) {
            customPlacements.value.push(clean);
        }
        Toast.fire({
            icon: 'success',
            title: `Area "${clean}" siap ditambahkan gudang`,
        });
    }
};

const removeEmptyPlacement = (placement) => {
    customPlacements.value = customPlacements.value.filter((p) => p !== placement);
    Toast.fire({
        icon: 'info',
        title: `Area "${placement}" dihapus`,
    });
};

// Modal Form Logic
const isModalOpen = ref(false);
const isEditing = ref(false);
const editId = ref(null);

const form = useForm({
    name: '',
    placement: '',
    description: '',
    status: 'aktif',
    capacity: null,
});

const openAddModal = (presetPlacement = '') => {
    isEditing.value = false;
    editId.value = null;
    form.reset();
    form.placement = presetPlacement;
    form.clearErrors();
    isModalOpen.value = true;
};

const openEditModal = (loc) => {
    isEditing.value = true;
    editId.value = loc.id;
    form.name = loc.name;
    form.placement = loc.placement || '';
    form.description = loc.description || '';
    form.status = loc.status || 'aktif';
    form.capacity = loc.capacity;
    form.clearErrors();
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    setTimeout(() => form.reset(), 200);
};

const submitForm = () => {
    if (isEditing.value) {
        form.put('/management/locations/' + editId.value, {
            onSuccess: () => {
                closeModal();
                Toast.fire({
                    icon: 'success',
                    title: 'Lokasi berhasil diperbarui',
                });
            },
            preserveScroll: true,
        });
    } else {
        form.post('/management/locations', {
            onSuccess: () => {
                closeModal();
                Toast.fire({
                    icon: 'success',
                    title: 'Lokasi berhasil ditambahkan',
                });
            },
            preserveScroll: true,
        });
    }
};

const deleteLocation = (loc) => {
    if (loc.spare_parts_count > 0) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: 'Lokasi ini tidak dapat dihapus karena masih memiliki barang terdaftar.',
            confirmButtonColor: '#312e81',
        });
        return;
    }

    Swal.fire({
        title: 'Apakah Anda yakin?',
        text: `Lokasi "${loc.name}" akan dihapus permanen!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete('/management/locations/' + loc.id, {
                preserveScroll: true,
                onSuccess: () => {
                    Toast.fire({
                        icon: 'success',
                        title: 'Lokasi berhasil dihapus',
                    });
                },
            });
        }
    });
};
</script>
