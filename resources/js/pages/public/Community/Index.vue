<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    GraduationCap,
    HeartHandshake,
    Leaf,
    Users,
} from 'lucide-vue-next';
import AlbumIndex from '@/components/marketing/AlbumIndex.vue';
import type { AlbumCard } from '@/components/marketing/AlbumIndex.vue';
import DecorShape from '@/components/marketing/DecorShape.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { contact } from '@/routes';
import * as community from '@/routes/community';

defineProps<{
    albums: AlbumCard[];
    totalPhotos: number;
    heroPhoto: string | null;
}>();

const showUrl = (slug: string): string => community.show(slug).url;

/**
 * What the company actually commits to, stated before any photos. The albums
 * below are the evidence; a page of pictures with no stated intent reads as a
 * scrapbook rather than a programme.
 */
const pillars = [
    {
        icon: HeartHandshake,
        title: 'Community outreach',
        description:
            'Feeding programmes, relief drives, and donations to families and barangays around Oroquieta City — organised and joined by our own staff.',
    },
    {
        icon: GraduationCap,
        title: 'Education & youth',
        description:
            'School supply drives, student visits, and mentoring for young people in Misamis Occidental deciding what kind of work they want to do.',
    },
    {
        icon: Leaf,
        title: 'Environment',
        description:
            'Coastal and river clean-ups, tree planting, and cutting waste in our own office — the part of this we control directly.',
    },
    {
        icon: Users,
        title: 'Local employment',
        description:
            'Careers that do not require leaving the province. Every role we fill for a client is a job kept in the community we come from.',
    },
];
</script>

<template>
    <MarketingLayout title="Community Services" transparent-header>
        <AlbumIndex
            :albums="albums"
            :total-photos="totalPhotos"
            :hero-photo="heroPhoto"
            page-name="Community Services"
            :show-url="showUrl"
            empty-message="Our next community activity has not been posted yet. Check back soon."
        >
            <template #heading>
                Community
                <span class="text-[#7bc043]">Services</span>
            </template>
            <template #lead>
                Corporate social responsibility at CorePathBPO — the outreach,
                drives, and programmes our team runs in the province we live and
                work in.
            </template>

            <template #before-albums>
                <!-- WHAT WE COMMIT TO -->
                <section
                    class="relative overflow-hidden bg-[#f5f7f9] py-16 lg:py-20"
                >
                    <DecorShape
                        variant="dots"
                        color="#7bc043"
                        class="mk-float-alt pointer-events-none absolute top-16 right-10 h-32 w-32 opacity-25"
                    />
                    <DecorShape
                        variant="rings"
                        color="#7bc043"
                        class="mk-spin-slow pointer-events-none absolute -bottom-12 -left-12 h-56 w-56 opacity-15"
                    />
                    <div class="relative mx-auto max-w-7xl px-5 lg:px-8">
                        <div class="max-w-3xl">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Corporate Social Responsibility
                            </p>
                            <h2
                                class="mt-3 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                            >
                                Growth here should be worth something to the
                                place it happens in.
                            </h2>
                            <p class="mt-4 text-base leading-7 text-[#4b6074]">
                                We are a Philippine company staffed by people
                                from Misamis Occidental. What we give back goes
                                to the same communities our team comes home to.
                            </p>
                        </div>

                        <div
                            class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div
                                v-for="pillar in pillars"
                                :key="pillar.title"
                                class="rounded-2xl border border-[#eceee6] bg-white p-6 transition hover:border-[#7bc043] hover:shadow-lg hover:shadow-[#0b2545]/5"
                            >
                                <span
                                    class="grid h-10 w-10 place-items-center rounded-xl bg-[#edf7e8] text-[#7bc043]"
                                >
                                    <component
                                        :is="pillar.icon"
                                        class="h-5 w-5"
                                    />
                                </span>
                                <h3
                                    class="mt-4 text-base font-bold text-[#0b2545]"
                                >
                                    {{ pillar.title }}
                                </h3>
                                <p
                                    class="mt-2 text-sm leading-6 text-[#4b6074]"
                                >
                                    {{ pillar.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
            </template>

            <template #after-albums>
                <!-- PARTNER CTA -->
                <section
                    class="border-t border-[#eceee6] bg-[#f8faf6] py-16 lg:py-20"
                >
                    <div class="mx-auto max-w-7xl px-5 lg:px-8">
                        <div
                            class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-[#0b2545] p-8 lg:flex-row lg:items-center lg:p-12"
                        >
                            <div class="max-w-2xl">
                                <h2
                                    class="text-2xl font-black tracking-tight text-white md:text-3xl"
                                >
                                    Running a programme we could help with?
                                </h2>
                                <p
                                    class="mt-3 text-base leading-7 text-white/70"
                                >
                                    We work with local schools, barangays, and
                                    non-profits on outreach our team can take
                                    part in. Tell us what you are organising.
                                </p>
                            </div>
                            <Link
                                :href="contact.url()"
                                class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-[#0b2545] transition hover:bg-[#6aad38]"
                            >
                                Get in touch
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                        </div>
                    </div>
                </section>
            </template>
        </AlbumIndex>
    </MarketingLayout>
</template>
