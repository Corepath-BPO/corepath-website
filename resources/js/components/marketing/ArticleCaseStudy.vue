<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Trophy } from 'lucide-vue-next';

export type ArticleCaseStudyData = {
    slug: string;
    headline: string;
    client: string | null;
    industry: string | null;
    summary: string | null;
    url: string;
};

defineProps<{
    caseStudy: ArticleCaseStudyData;
}>();
</script>

<template>
    <aside
        class="mt-8 overflow-hidden rounded-2xl border border-[#eceee6] bg-[#0b2545] p-7 lg:p-8"
    >
        <span
            class="inline-flex items-center gap-2 text-[11px] font-bold tracking-wider text-[#7bc043] uppercase"
        >
            <Trophy class="h-3.5 w-3.5" />
            Case study
        </span>
        <h2 class="mt-3 text-xl font-black tracking-tight text-white">
            {{ caseStudy.headline }}
        </h2>
        <p
            v-if="caseStudy.summary"
            class="mt-3 text-sm leading-7 text-white/70"
        >
            {{ caseStudy.summary }}
        </p>
        <p
            v-if="caseStudy.client || caseStudy.industry"
            class="mt-2 text-xs font-semibold tracking-wide text-white/45 uppercase"
        >
            {{
                [caseStudy.client, caseStudy.industry]
                    .filter(Boolean)
                    .join(' · ')
            }}
        </p>
        <Link
            :href="caseStudy.url"
            class="mt-5 inline-flex items-center gap-2 rounded-full bg-[#7bc043] px-5 py-2.5 text-xs font-bold tracking-wide text-white uppercase transition hover:bg-[#69a935]"
        >
            Read what changed
            <ArrowRight class="h-3.5 w-3.5" />
        </Link>
    </aside>
</template>
