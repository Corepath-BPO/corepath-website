<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import { submit as submitFile } from '@/actions/App/Http/Controllers/Employee/My201FileController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

type Block = { title: string; body: string; confirm: string };

const props = defineProps<{
    declaration: {
        version: string;
        blocks: Record<string, Block>;
        acknowledgment: { title: string; intro: string; points: string[] };
    };
}>();

const keys = computed(() => Object.keys(props.declaration.blocks));

const form = useForm<{ version: string; consents: Record<string, boolean> }>({
    version: props.declaration.version,
    consents: Object.fromEntries(keys.value.map((key) => [key, false])),
});

// Every consent is separate, so the submit stays disabled until each one is
// ticked rather than relying on the server to bounce it back.
const allAccepted = computed(() =>
    keys.value.every((key) => form.consents[key]),
);

const send = () => form.post(submitFile.url(), { preserveScroll: true });
</script>

<template>
    <section class="rounded-xl border border-primary/30 bg-card p-4">
        <div class="mb-4 flex items-center gap-2">
            <ShieldCheck class="h-5 w-5 text-primary" />
            <h3 class="font-semibold">Certification &amp; Consent</h3>
        </div>

        <p class="mb-4 text-sm text-muted-foreground">
            Read each section below. You must accept all three before your
            Information Sheet can be submitted. Once submitted, changes are made
            by HR at your request.
        </p>

        <div class="flex flex-col gap-5">
            <div
                v-for="key in keys"
                :key="key"
                class="rounded-lg border bg-background p-4"
            >
                <h4 class="mb-2 text-sm font-semibold tracking-wide uppercase">
                    {{ props.declaration.blocks[key].title }}
                </h4>

                <p
                    v-for="(paragraph, index) in props.declaration.blocks[
                        key
                    ].body.split('\n\n')"
                    :key="index"
                    class="mb-2 text-sm leading-relaxed text-muted-foreground"
                >
                    {{ paragraph }}
                </p>

                <div class="mt-3 flex items-start gap-2">
                    <Checkbox
                        :id="`consent-${key}`"
                        v-model="form.consents[key]"
                        :aria-describedby="`consent-${key}-label`"
                    />
                    <Label
                        :id="`consent-${key}-label`"
                        :for="`consent-${key}`"
                        class="text-sm leading-snug font-normal"
                    >
                        {{ props.declaration.blocks[key].confirm }}
                    </Label>
                </div>

                <p
                    v-if="form.errors[`consents.${key}` as never]"
                    class="mt-2 text-sm text-destructive"
                >
                    {{ form.errors[`consents.${key}` as never] }}
                </p>
            </div>

            <div class="rounded-lg bg-muted p-4">
                <h4 class="mb-2 text-sm font-semibold">
                    {{ props.declaration.acknowledgment.title }}
                </h4>
                <p class="mb-2 text-sm">
                    {{ props.declaration.acknowledgment.intro }}
                </p>
                <ul class="list-disc pl-5 text-sm text-muted-foreground">
                    <li
                        v-for="point in props.declaration.acknowledgment.points"
                        :key="point"
                    >
                        {{ point }}
                    </li>
                </ul>
            </div>

            <p v-if="form.errors.version" class="text-sm text-destructive">
                {{ form.errors.version }}
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <Button
                    :disabled="!allAccepted || form.processing"
                    @click="send"
                >
                    SUBMIT
                </Button>
                <span class="text-xs text-muted-foreground">
                    Submitting locks your Information Sheet. Later corrections
                    go through HR.
                </span>
            </div>
        </div>
    </section>
</template>
