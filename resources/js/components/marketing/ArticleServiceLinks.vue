<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

export type ServiceLinkData = {
    route: string;
    label: string;
    blurb: string | null;
    url: string;
};

defineProps<{
    links: ServiceLinkData[];
}>();
</script>

<template>
    <aside class="mt-12 border-t border-[#eceee6] pt-8">
        <h2 class="text-xs font-bold tracking-wider text-[#7d8a9a] uppercase">
            What we do about this
        </h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            <li v-for="link in links" :key="link.route">
                <Link
                    :href="link.url"
                    class="group flex h-full items-start gap-3 rounded-xl border border-[#eceee6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                >
                    <span class="min-w-0 flex-1">
                        <span
                            class="block text-sm font-bold text-[#0b2545] group-hover:text-[#4a7a1f]"
                        >
                            {{ link.label }}
                        </span>
                        <span
                            v-if="link.blurb"
                            class="mt-1 block text-xs leading-5 text-[#4b6074]"
                        >
                            {{ link.blurb }}
                        </span>
                    </span>
                    <ArrowRight
                        class="mt-0.5 h-4 w-4 shrink-0 text-[#7bc043] transition group-hover:translate-x-0.5"
                    />
                </Link>
            </li>
        </ul>
    </aside>
</template>
