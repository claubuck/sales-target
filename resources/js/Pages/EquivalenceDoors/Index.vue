<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import ListDoorsComponent from './Partials/ListDoorsComponent.vue';
import { ref } from 'vue';

const props = defineProps({
    equivalenceDoors: Object,
    syncStatus: Object,
});

</script>

<template>
    <Head title="Objetivos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Lista de puntos de venta</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white p-4 overflow-hidden shadow-sm sm:rounded-lg">
                    <ListDoorsComponent :doors = equivalenceDoors :sync-status="syncStatus" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
