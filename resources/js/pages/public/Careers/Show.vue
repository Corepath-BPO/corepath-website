<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { MapPin } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import * as careers from '@/routes/careers';

const props = defineProps<{
    job: {
        title: string;
        slug: string;
        location: string | null;
        employment_type: string;
        department_name: string | null;
        description: string;
        banner_path: string | null;
    };
}>();

const form = useForm<{
    full_name: string;
    email: string;
    phone: string;
    linkedin_url: string;
    portfolio_url: string;
    expected_salary: string;
    available_from: string;
    resume: File | null;
}>({
    full_name: '',
    email: '',
    phone: '',
    linkedin_url: '',
    portfolio_url: '',
    expected_salary: '',
    available_from: '',
    resume: null,
});

const onResume = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.resume = target.files?.[0] ?? null;
};

const submit = () => {
    form.post(careers.apply(props.job.slug).url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <MarketingLayout
        :title="`${job.title} | CorePathBPO`"
        :description="`Apply for the ${job.title} role at CorePathBPO.`"
    >
        <article class="mx-auto max-w-3xl px-4 py-16 sm:py-24">
            <img v-if="job.banner_path" :src="job.banner_path" :alt="job.title" class="mb-8 w-full rounded-xl object-cover" />
            <p class="text-sm font-semibold tracking-wider text-primary uppercase">{{ job.department_name ?? 'Careers' }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ job.title }}</h1>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                <span class="inline-flex items-center gap-1"><MapPin class="h-4 w-4" />{{ job.location ?? 'Flexible' }}</span>
                <span>{{ job.employment_type }}</span>
            </div>

            <!-- Body HTML is sanitized server-side before storage. -->
            <div class="prose prose-sm dark:prose-invert mt-8 max-w-none" v-html="job.description"></div>

            <div class="mt-12 rounded-xl border bg-card p-6">
                <h2 class="text-lg font-semibold">Apply for this role</h2>
                <form class="mt-5 grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                    <div>
                        <label class="text-sm font-medium" for="full_name">Full name</label>
                        <Input id="full_name" v-model="form.full_name" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.full_name" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="email">Email</label>
                        <Input id="email" v-model="form.email" type="email" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="phone">Phone</label>
                        <Input id="phone" v-model="form.phone" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="expected_salary">Expected salary</label>
                        <Input id="expected_salary" v-model="form.expected_salary" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.expected_salary" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="linkedin_url">LinkedIn URL</label>
                        <Input id="linkedin_url" v-model="form.linkedin_url" type="url" class="mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.linkedin_url" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="portfolio_url">Portfolio URL</label>
                        <Input id="portfolio_url" v-model="form.portfolio_url" type="url" class="mt-2" placeholder="https://" />
                        <InputError class="mt-1" :message="form.errors.portfolio_url" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="available_from">Available from</label>
                        <Input id="available_from" v-model="form.available_from" type="date" class="mt-2" />
                        <InputError class="mt-1" :message="form.errors.available_from" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="resume">Resume (PDF)</label>
                        <input id="resume" type="file" accept="application/pdf" class="mt-2 block w-full text-sm" @change="onResume" />
                        <InputError class="mt-1" :message="form.errors.resume" />
                    </div>
                    <div class="sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Submitting…' : 'Submit application' }}
                        </Button>
                    </div>
                </form>
            </div>
        </article>
    </MarketingLayout>
</template>
