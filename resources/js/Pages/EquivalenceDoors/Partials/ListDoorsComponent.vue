<template>
    <div class="px-4 sm:px-6 lg:px-8">
      <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
          <h1 class="text-base font-semibold text-gray-900">Puertas</h1>
          <p class="mt-2 text-sm text-gray-700">
            Listado de equivalencias de puertas de comercial.
          </p>
          <p class="mt-1 text-sm text-gray-500">
            <template v-if="syncStatus.running">Actualizando datos desde el Drive...</template>
            <template v-else-if="syncStatus.lastImportedAt">Datos del Drive actualizados el {{ syncStatus.lastImportedAt }}.</template>
          </p>
          <p v-if="syncStatus.failedAt && !syncStatus.running" class="mt-1 text-sm text-red-600">
            La actualización del {{ syncStatus.failedAt }} falló. Los datos anteriores no se modificaron.
          </p>
        </div>
        <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex sm:flex-none sm:space-x-3">
          <button
            type="button"
            :disabled="syncStatus.running"
            @click="confirmSync"
            class="mb-2 block w-full rounded-md bg-white px-3 py-2 text-center text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 sm:mb-0 sm:w-auto"
          >
            {{ syncStatus.running ? "Actualizando..." : "Actualizar datos del Drive" }}
          </button>
          <Link
            :href="route('doors.create')"
            class="block rounded-md bg-indigo-600 px-3 py-2 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
          >
            Nueva puerta
          </Link>
        </div>
      </div>
      <div class="mt-6 sm:flex sm:items-center sm:justify-between">
        <input
          v-model="search"
          type="text"
          placeholder="Buscar por cliente, sucursal o puerta..."
          class="block w-full sm:max-w-md rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
        />
        <p class="mt-2 sm:mt-0 text-sm text-gray-500">
          {{ filteredDoors.length }} de {{ doors.length }} puertas
        </p>
      </div>
      <div class="mt-4 flow-root">
        <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
          <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
            <table class="min-w-full divide-y divide-gray-300">
              <thead>
                <tr>
                  <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-0">
                    Cliente
                  </th>
                  <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">
                    Sucursal Comercial
                  </th>
                  <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">
                    Sucursal Objetivo BA
                  </th>
                  <th>
                    <span class="sr-only">Acciones</span>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200">
                <tr v-if="filteredDoors.length === 0">
                  <td colspan="4" class="py-4 text-sm text-gray-500 text-center">
                    No hay puertas que coincidan con la búsqueda.
                  </td>
                </tr>
                <tr v-for="door in filteredDoors" :key="door.id">
                  <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-0">
                    {{ door.client }}
                  </td>
                  <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                    {{ door.sucursal }}
                  </td>
                  <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                    {{ door.sucursal_objetivo_ba }}
                  </td>
                  <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 flex space-x-3">
                    <div class="relative group">
                      <Link
                        :href="route('doors.edit', door.id)"
                        class="text-blue-600 hover:text-blue-900"
                        title="Editar"
                      >
                        <PencilIcon class="w-5 h-5" />
                      </Link>
                      <span class="absolute bottom-full mb-1 hidden w-max bg-gray-800 text-white text-xs rounded py-1 px-2 group-hover:block">
                        Editar
                      </span>
                    </div>
                    <div class="relative group">
                      <button
                        type="button"
                        @click="confirmDelete(door)"
                        class="text-red-600 hover:text-red-900"
                        title="Eliminar"
                      >
                        <TrashIcon class="w-5 h-5" />
                      </button>
                      <span class="absolute bottom-full mb-1 hidden w-max bg-gray-800 text-white text-xs rounded py-1 px-2 group-hover:block">
                        Eliminar
                      </span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </template>
  
  <script setup>
  import { Link, router } from "@inertiajs/vue3";
  import { PencilIcon, TrashIcon } from "@heroicons/vue/24/solid";
  import { ref, computed, watch, onBeforeUnmount } from "vue";

  const props = defineProps({
    doors: Object,
    syncStatus: Object,
  });

  // Mientras se actualiza, se consulta el estado sin recargar el resto de la pagina
  let syncPolling = null;

  watch(
    () => props.syncStatus.running,
    (running) => {
      clearInterval(syncPolling);
      if (running) {
        syncPolling = setInterval(() => router.reload({ only: ["syncStatus"] }), 5000);
      }
    },
    { immediate: true }
  );

  onBeforeUnmount(() => clearInterval(syncPolling));

  function confirmSync() {
    if (confirm("¿Actualizar los datos desde el Drive? Los objetivos ya creados no cambian.")) {
      router.post(route("doors.sync"), {}, { preserveScroll: true });
    }
  }

  const search = ref("");

  // Sin mayusculas ni acentos: "cordoba" encuentra "Córdoba"
  const normalize = (value) =>
    String(value ?? "")
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase();

  // Todas las palabras buscadas tienen que aparecer en cliente, sucursal o puerta
  const filteredDoors = computed(() => {
    const words = normalize(search.value).split(/\s+/).filter(Boolean);
    if (!words.length) return props.doors;

    return props.doors.filter((door) => {
      const text = normalize(`${door.client} ${door.sucursal} ${door.sucursal_objetivo_ba}`);
      return words.every((word) => text.includes(word));
    });
  });

  function confirmDelete(door) {
    if (confirm(`¿Eliminar la puerta "${door.sucursal_objetivo_ba}"?`)) {
      router.delete(route("doors.destroy", door.id), {
        preserveScroll: true,
      });
    }
  }
  </script>
  