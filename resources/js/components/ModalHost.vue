<script setup>
import { onMounted, onUnmounted, ref, watch, nextTick } from 'vue';
import { closeModal, ui } from '../store';

const ok = ref(null);

function confirm() {
    const action = ui.modal?.onConfirm;
    closeModal();
    action?.();
}

function onKey(event) {
    if (event.key === 'Escape' && ui.modal) closeModal();
}

watch(() => ui.modal, async (modal) => {
    if (!modal) return;
    await nextTick();
    ok.value?.focus();
});

onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <div v-if="ui.modal" class="overlay" @click.self="closeModal">
        <div class="modal" role="dialog" aria-modal="true">
            <div class="modal-head">{{ ui.modal.title }}</div>
            <div class="modal-body">
                <template v-if="ui.modal.body">{{ ui.modal.body }}</template>
                <div v-if="ui.modal.bodyHtml" v-html="ui.modal.bodyHtml"></div>
            </div>
            <div class="modal-foot">
                <button class="btn" type="button" @click="closeModal">{{ ui.modal.cancel || 'Cancel' }}</button>
                <button ref="ok" class="btn" :class="ui.modal.danger ? 'btn-danger' : 'btn-primary'" type="button" @click="confirm">
                    {{ ui.modal.confirm || 'Confirm' }}
                </button>
            </div>
        </div>
    </div>
</template>
