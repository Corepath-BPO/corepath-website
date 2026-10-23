<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Cookie } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Switch } from '@/components/ui/switch';
import {
    ALL_COOKIES,
    consent,
    NO_OPTIONAL_COOKIES,
    preferencesOpen,
    saveConsent,
} from '@/lib/cookieConsent';
import type { ConsentCategory, ConsentChoices } from '@/lib/cookieConsent';
import { cookiePolicy } from '@/routes';

type CategoryRow = {
    key: ConsentCategory | 'necessary';
    label: string;
    purpose: string;
};

const categories: CategoryRow[] = [
    {
        key: 'necessary',
        label: 'Strictly Necessary',
        purpose: 'Website security and essential functionality.',
    },
    {
        key: 'analytics',
        label: 'Analytics',
        purpose: 'Google Analytics 4 and website traffic measurement.',
    },
    {
        key: 'marketing',
        label: 'Marketing',
        purpose:
            'Apollo.io business visitor identification, and advertising measurement and remarketing.',
    },
    {
        key: 'functional',
        label: 'Functional',
        purpose: 'Optional preferences and embedded features.',
    },
];

/** The switches in the panel, seeded from whatever was last saved. */
const draft = ref<ConsentChoices>({ ...NO_OPTIONAL_COOKIES });

watch(preferencesOpen, (open) => {
    if (open) {
        draft.value = { ...(consent.value ?? NO_OPTIONAL_COOKIES) };
    }
});

const outlineClass =
    'border-[#cdd9e6] bg-white text-[#0b2545] hover:bg-[#eef4fb] hover:text-[#0b2545]';
const primaryClass = 'bg-[#0b2545] text-white hover:bg-[#123b70]';
</script>

<template>
    <div>
        <section
            v-if="consent === null && !preferencesOpen"
            role="region"
            aria-labelledby="cookie-consent-title"
            class="fixed inset-x-4 bottom-4 z-[60] mx-auto max-w-4xl rounded-2xl border border-[#dbe4ee] bg-white p-5 text-[#0b2545] shadow-2xl shadow-[#0b2545]/15 md:p-6"
        >
            <h2
                id="cookie-consent-title"
                class="flex items-center gap-2 text-base font-black"
            >
                <Cookie class="h-5 w-5" aria-hidden="true" />
                We Value Your Privacy
            </h2>
            <p class="mt-3 text-sm leading-6 text-[#2b415b] md:text-base">
                We use cookies to ensure our website functions properly,
                understand visitor activity, and improve your experience. You
                can accept all cookies, reject non-essential cookies, or
                customize your preferences. Read our
                <Link
                    :href="cookiePolicy.url()"
                    class="inline-flex items-center gap-0.5 font-semibold underline decoration-dotted underline-offset-4 hover:text-[#123b70]"
                >
                    Cookie Policy
                    <ArrowUpRight
                        class="h-3.5 w-3.5"
                        aria-hidden="true"
                    /> </Link
                >.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <Button :class="primaryClass" @click="saveConsent(ALL_COOKIES)">
                    Accept All
                </Button>
                <Button
                    variant="outline"
                    :class="outlineClass"
                    @click="saveConsent(NO_OPTIONAL_COOKIES)"
                >
                    Reject Optional
                </Button>
                <Button
                    variant="outline"
                    :class="outlineClass"
                    @click="preferencesOpen = true"
                >
                    Customize
                </Button>
            </div>
        </section>

        <Dialog v-model:open="preferencesOpen">
            <DialogContent class="bg-white text-[#0b2545] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 font-black">
                        <Cookie class="h-5 w-5" aria-hidden="true" />
                        Cookie preferences
                    </DialogTitle>
                    <DialogDescription class="text-[#4b6074]">
                        Choose which optional cookies we may use. You can change
                        this at any time from "Cookie settings" at the bottom of
                        every page.
                    </DialogDescription>
                </DialogHeader>

                <ul class="divide-y divide-[#e4ebf2]">
                    <li
                        v-for="category in categories"
                        :key="category.key"
                        class="flex items-start justify-between gap-4 py-3"
                    >
                        <div>
                            <p
                                :id="`cookie-category-${category.key}`"
                                class="font-bold"
                            >
                                {{ category.label }}
                            </p>
                            <p class="mt-0.5 text-sm text-[#4b6074]">
                                {{ category.purpose }}
                            </p>
                        </div>
                        <span
                            v-if="category.key === 'necessary'"
                            class="shrink-0 pt-0.5 text-xs font-bold text-[#123b70]"
                        >
                            Always active
                        </span>
                        <Switch
                            v-else
                            v-model="draft[category.key]"
                            :aria-labelledby="`cookie-category-${category.key}`"
                            class="mt-1 data-checked:bg-[#0b2545]"
                        />
                    </li>
                </ul>

                <DialogFooter class="gap-2 sm:justify-between">
                    <Button
                        variant="outline"
                        :class="outlineClass"
                        @click="saveConsent(draft)"
                    >
                        Save preferences
                    </Button>
                    <Button
                        :class="primaryClass"
                        @click="saveConsent(ALL_COOKIES)"
                    >
                        Accept All
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
