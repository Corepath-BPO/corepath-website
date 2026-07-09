<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Briefcase, MapPin } from 'lucide-vue-next';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as careers from '@/routes/careers';

defineProps<{
    jobs: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        banner_path: string | null;
    }[];
}>();
</script>

<template>
    <MarketingLayout
        title="Careers | CorePathBPO"
        description="Explore open roles at CorePathBPO and apply to join our offshore team."
    >
        <section class="mx-auto max-w-5xl px-4 py-16 sm:py-24">
            <p class="text-sm font-semibold tracking-wider text-primary uppercase">Careers</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Join the CorePathBPO team</h1>
            <p class="mt-3 max-w-2xl text-muted-foreground">Explore our open roles and apply in minutes.</p>

            <div v-if="jobs.length === 0" class="mt-12 rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                <Briefcase class="mx-auto h-6 w-6" />
                <p class="mt-3 text-sm">No open positions right now. Please check back soon.</p>
            </div>

            <div v-else class="mt-10 grid gap-4">
                <Link
                    v-for="job in jobs"
                    :key="job.slug"
                    :href="careers.show(job.slug).url"
                    class="group flex items-center justify-between gap-4 rounded-xl border bg-card p-5 transition hover:border-primary/50 hover:shadow-sm"
                >
                    <div>
                        <h2 class="font-semibold group-hover:text-primary">{{ job.title }}</h2>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                            <span v-if="job.department_name">{{ job.department_name }}</span>
                            <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" />{{ job.location ?? 'Flexible' }}</span>
                            <span>{{ job.employment_type }}</span>
                        </div>
                    </div>
                    <ArrowRight class="h-5 w-5 shrink-0 text-muted-foreground transition group-hover:translate-x-1 group-hover:text-primary" />
                </Link>
            </div>
        </section>
    </MarketingLayout>
</template>
