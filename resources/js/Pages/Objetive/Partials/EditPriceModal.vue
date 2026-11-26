<script setup>
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Modal from "@/Components/Modal.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { useForm } from "@inertiajs/vue3";
import { watch } from "vue";

const props = defineProps({
  show: Boolean,
  id: Number,
  price: Number,
  manual: Boolean,
  pointOfSale: String,
});

const emit = defineEmits(["close"]);

const form = useForm({
  price: props.price ?? 0,
  sellout_detail_id: props.id,
});

// Sincronizar el formulario con la fila cada vez que se abre el modal
watch(
  () => [props.show, props.price, props.id],
  ([show, newPrice, newId]) => {
    if (show && newId != null) {
      form.price = Math.round(newPrice ?? 0);
      form.sellout_detail_id = newId;
      form.clearErrors();
    }
  },
  { immediate: true }
);

const closeModal = () => {
  emit("close");
  form.clearErrors();
};

const savePrice = () => {
  form.post(route("sellout-detail.edit-price"), {
    preserveScroll: true,
    onSuccess: () => closeModal(),
  });
};

const backToAutomatic = () => {
  form
    .transform((data) => ({ ...data, price: null }))
    .post(route("sellout-detail.edit-price"), {
      preserveScroll: true,
      onSuccess: () => closeModal(),
      onFinish: () => form.transform((data) => data),
    });
};
</script>

<template>
  <section class="space-y-6">
    <Modal :show="show" @close="closeModal">
      <div class="p-6">
        <h2 class="text-lg font-medium text-gray-900">Facturación</h2>

        <p class="mt-1 text-sm text-gray-600">
          Cargá a mano la facturación de {{ pointOfSale }}. El monto se mantiene
          aunque después cambies el porcentaje de la marca o las unidades.
        </p>
        <p v-if="manual" class="mt-1 text-sm text-amber-700">
          Esta fila ya tiene un monto manual.
        </p>
        <div class="mt-4">
          <InputLabel for="price" value="Facturación ($)" />
          <TextInput
            id="price"
            type="number"
            step="0.01"
            min="0"
            v-model="form.price"
            class="mt-1 block w-full"
            placeholder="Ingresá el monto"
            @keyup.enter="savePrice"
          />
          <InputError :message="form.errors.price" class="mt-2" />
        </div>

        <div class="mt-6 flex justify-between">
          <div>
            <SecondaryButton
              v-if="manual"
              :disabled="form.processing"
              @click="backToAutomatic"
            >
              Volver al cálculo automático
            </SecondaryButton>
          </div>
          <div class="flex">
            <SecondaryButton @click="closeModal"> Cancelar </SecondaryButton>
            <PrimaryButton
              class="ms-3"
              :class="{ 'opacity-25': form.processing }"
              :disabled="form.processing"
              @click="savePrice"
            >
              Guardar
            </PrimaryButton>
          </div>
        </div>
      </div>
    </Modal>
  </section>
</template>
