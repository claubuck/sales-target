<script setup>
import { computed, ref } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Modal from "@/Components/Modal.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";

const props = defineProps({
  brands: Array,
  doors: Array,
  doorPrices: Array,
});

const selectClass =
  "mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm";

// Puertas agrupadas por cadena para el select
const doorsByClient = computed(() => {
  const groups = {};
  (props.doors ?? []).forEach((door) => {
    const client = door.client ?? "Sin cadena";
    if (!groups[client]) groups[client] = [];
    groups[client].push(door.point_of_sale);
  });
  return groups;
});

const brandPrice = (brandName) => {
  const brand = (props.brands ?? []).find((b) => b.name === brandName);
  return brand ? Number(brand.weighted_price) : null;
};

const formatMoney = (value) =>
  value === null || value === undefined || isNaN(Number(value))
    ? "-"
    : "$" +
      Number(value).toLocaleString("es-AR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      });

// Alta / edición
const showModal = ref(false);
const editing = ref(null);

const form = useForm({
  brand: "",
  point_of_sale: "",
  weighted_price: "",
});

const openCreate = () => {
  editing.value = null;
  form.reset();
  form.clearErrors();
  showModal.value = true;
};

const openEdit = (row) => {
  editing.value = row;
  form.brand = row.brand;
  form.point_of_sale = row.point_of_sale;
  form.weighted_price = Number(row.weighted_price).toFixed(2);
  form.clearErrors();
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
  form.clearErrors();
};

const submit = () => {
  const options = { preserveScroll: true, onSuccess: () => closeModal() };
  if (editing.value) {
    form.put(route("weighted-price.doors.update", editing.value.id), options);
  } else {
    form.post(route("weighted-price.doors.store"), options);
  }
};

const destroy = (row) => {
  if (
    !confirm(
      `¿Borrar el precio especial de ${row.brand} en ${row.point_of_sale}? Esa puerta vuelve a usar el precio de la marca.`
    )
  ) {
    return;
  }
  router.delete(route("weighted-price.doors.destroy", row.id), {
    preserveScroll: true,
  });
};
</script>

<template>
  <div>
    <div class="sm:flex sm:items-center">
      <div class="sm:flex-auto">
        <h3 class="text-base font-semibold leading-6 text-gray-900">
          Precios especiales por puerta
        </h3>
        <p class="mt-1 text-sm text-gray-600">
          Si una marca tiene un precio especial en una puerta, se usa en lugar
          del precio general de la marca. Se aplica al cambiar el porcentaje de
          la marca o las unidades en un objetivo. Las filas con facturación
          manual no cambian.
        </p>
      </div>
      <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
        <PrimaryButton @click="openCreate">Agregar precio por puerta</PrimaryButton>
      </div>
    </div>

    <p v-if="!doorPrices?.length" class="mt-4 text-sm text-gray-500">
      Todavía no hay precios especiales. Todas las puertas usan el precio de la marca.
    </p>

    <table v-else class="mt-4 min-w-full divide-y divide-gray-300">
      <thead>
        <tr>
          <th class="py-2 pr-3 text-left text-sm font-semibold text-gray-900">Marca</th>
          <th class="px-3 py-2 text-left text-sm font-semibold text-gray-900">Cadena</th>
          <th class="px-3 py-2 text-left text-sm font-semibold text-gray-900">Puerta</th>
          <th class="px-3 py-2 text-right text-sm font-semibold text-gray-900">Precio especial</th>
          <th class="px-3 py-2 text-right text-sm font-semibold text-gray-900">Precio de la marca</th>
          <th class="py-2 pl-3"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <tr v-for="row in doorPrices" :key="row.id">
          <td class="whitespace-nowrap py-2 pr-3 text-sm font-medium text-gray-900">{{ row.brand }}</td>
          <td class="whitespace-nowrap px-3 py-2 text-sm text-gray-500">{{ row.client ?? "-" }}</td>
          <td class="whitespace-nowrap px-3 py-2 text-sm text-gray-900">{{ row.point_of_sale }}</td>
          <td class="whitespace-nowrap px-3 py-2 text-right text-sm font-semibold text-gray-900">
            {{ formatMoney(row.weighted_price) }}
          </td>
          <td class="whitespace-nowrap px-3 py-2 text-right text-sm text-gray-500">
            {{ formatMoney(brandPrice(row.brand)) }}
          </td>
          <td class="whitespace-nowrap py-2 pl-3 text-right text-sm">
            <button class="text-indigo-600 hover:underline" @click="openEdit(row)">Editar</button>
            <button class="ml-4 text-red-600 hover:underline" @click="destroy(row)">Borrar</button>
          </td>
        </tr>
      </tbody>
    </table>

    <Modal :show="showModal" @close="closeModal">
      <div class="p-6">
        <h2 class="text-lg font-medium text-gray-900">
          {{ editing ? "Editar precio por puerta" : "Agregar precio por puerta" }}
        </h2>

        <div class="mt-4">
          <InputLabel for="door_brand" value="Marca" />
          <select id="door_brand" v-model="form.brand" :class="selectClass">
            <option value="" disabled>Elegí la marca</option>
            <option v-for="brand in brands" :key="brand.id" :value="brand.name">
              {{ brand.name }}
            </option>
          </select>
          <InputError :message="form.errors.brand" class="mt-2" />
        </div>

        <div class="mt-4">
          <InputLabel for="door_pos" value="Puerta" />
          <select id="door_pos" v-model="form.point_of_sale" :class="selectClass">
            <option value="" disabled>Elegí la puerta</option>
            <optgroup v-for="(list, client) in doorsByClient" :key="client" :label="client">
              <option v-for="pos in list" :key="pos" :value="pos">{{ pos }}</option>
            </optgroup>
          </select>
          <InputError :message="form.errors.point_of_sale" class="mt-2" />
        </div>

        <div class="mt-4">
          <InputLabel for="door_price" value="Precio ponderado en esta puerta" />
          <TextInput
            id="door_price"
            v-model="form.weighted_price"
            type="number"
            step="0.01"
            min="0"
            class="mt-1 block w-full"
          />
          <p v-if="form.brand" class="mt-1 text-xs text-gray-500">
            Precio general de {{ form.brand }}: {{ formatMoney(brandPrice(form.brand)) }}
          </p>
          <InputError :message="form.errors.weighted_price" class="mt-2" />
        </div>

        <div class="mt-6 flex justify-end">
          <SecondaryButton @click="closeModal">Cancelar</SecondaryButton>
          <PrimaryButton
            class="ms-3"
            :class="{ 'opacity-25': form.processing }"
            :disabled="form.processing"
            @click="submit"
          >
            Guardar
          </PrimaryButton>
        </div>
      </div>
    </Modal>
  </div>
</template>
