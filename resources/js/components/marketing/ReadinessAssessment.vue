<script setup lang="ts">
import { Link, useHttp } from '@inertiajs/vue3';
import { ArrowRight, RotateCcw } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { store as logToolUsage } from '@/actions/App/Http/Controllers/ToolUsageController';
import ToolResultsCapture from '@/components/marketing/ToolResultsCapture.vue';
import { bandFor, readinessAnswers, readinessQuestions } from '@/lib/readiness';
import type { ReadinessAnswer } from '@/lib/readiness';
import { rememberToolToken, toolToken, tokenFrom } from '@/lib/toolUsage';
import { contact, savingsCalculator } from '@/routes';

const props = withDefaults(
    defineProps<{
        /** Null while no scorecard PDF has been published. */
        scorecardUrl?: string | null;
        /** Where the standalone page links; the contact page scrolls instead. */
        consultationHref?: string;
    }>(),
    {
        scorecardUrl: null,
        consultationHref: '',
    },
);

const answers = ref<(ReadinessAnswer | null)[]>(
    readinessQuestions.map(() => null),
);

const resultRef = ref<HTMLElement | null>(null);

const answeredCount = computed(
    () => answers.value.filter((answer) => answer !== null).length,
);

const isComplete = computed(
    () => answeredCount.value === readinessQuestions.length,
);

const score = computed(() =>
    answers.value.reduce((total: number, answer) => {
        const choice = readinessAnswers.find((c) => c.value === answer);

        return total + (choice?.points ?? 0);
    }, 0),
);

const band = computed(() => bandFor(score.value));

const consultationLink = computed(
    () => props.consultationHref || `${contact.url()}#consultation`,
);

/**
 * The lowest band offers a download. Until a scorecard file exists, it sends
 * the visitor to the consultation rather than to a link that 404s.
 */
const bandCta = computed(() => {
    if (band.value.action === 'scorecard') {
        return props.scorecardUrl
            ? {
                  label: band.value.ctaLabel,
                  href: props.scorecardUrl,
                  download: true,
              }
            : {
                  label: 'Talk Through What to Prepare',
                  href: consultationLink.value,
                  download: false,
              };
    }

    return {
        label: band.value.ctaLabel,
        href: consultationLink.value,
        download: false,
    };
});

const TOOL = 'readiness_assessment';

const usageToken = ref<string | null>(null);

type ReadinessLog = {
    tool: string;
    token: string | null;
    results: { answers: (ReadinessAnswer | null)[] };
    score: number;
    band: string;
};

const log = useHttp<ReadinessLog>({
    tool: TOOL,
    token: null,
    results: { answers: [] },
    score: 0,
    band: '',
});

/**
 * Record the completed run. Anonymous: nothing here identifies the visitor,
 * and the point is the aggregate -- which band the traffic actually lands in.
 */
function recordRun(): void {
    log.token = usageToken.value;
    log.results = { answers: [...answers.value] };
    log.score = score.value;
    log.band = band.value.title;

    log.post(logToolUsage.url(), {
        onSuccess: (response: unknown) => {
            const token = tokenFrom(response);

            if (token) {
                usageToken.value = token;
                rememberToolToken(TOOL, token);
            }
        },
    });
}

// Fires when the last answer lands, and again whenever one is changed after
// that -- the run is updated rather than duplicated.
watch([isComplete, score], ([complete]) => {
    if (complete) {
        recordRun();
    }
});

function answer(index: number, value: ReadinessAnswer): void {
    answers.value[index] = value;

    if (answers.value.every((given) => given !== null)) {
        // The result sits below the last question, which on a phone is off
        // screen by the time it is answered.
        requestAnimationFrame(() =>
            resultRef.value?.scrollIntoView({
                behavior: 'smooth',
                block: 'center',
            }),
        );
    }
}

function retake(): void {
    answers.value = readinessQuestions.map(() => null);
    // A retake is a fresh run rather than an edit of the one already logged.
    usageToken.value = toolToken(TOOL);
}
</script>

<template>
    <div>
        <div
            class="flex items-center gap-4 rounded-xl border border-[#eceee6] bg-white px-5 py-4"
        >
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#eceee6]">
                <div
                    class="h-full rounded-full bg-[#7bc043] transition-all duration-300"
                    :style="{
                        width: `${(answeredCount / readinessQuestions.length) * 100}%`,
                    }"
                ></div>
            </div>
            <p class="text-xs font-bold whitespace-nowrap text-[#4b6074]">
                {{ answeredCount }} of {{ readinessQuestions.length }} answered
            </p>
        </div>

        <ol class="mt-5 space-y-4">
            <li
                v-for="(question, index) in readinessQuestions"
                :key="question"
                class="rounded-xl border border-[#eceee6] bg-white p-6"
            >
                <fieldset>
                    <legend
                        class="flex gap-3 text-sm leading-7 font-bold text-[#0b2545] md:text-base"
                    >
                        <span class="text-[#7bc043]">{{ index + 1 }}.</span>
                        <span>{{ question }}</span>
                    </legend>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <label
                            v-for="choice in readinessAnswers"
                            :key="choice.value"
                            class="cursor-pointer"
                        >
                            <input
                                :name="`readiness-${index}`"
                                :value="choice.value"
                                :checked="answers[index] === choice.value"
                                type="radio"
                                class="peer sr-only"
                                @change="answer(index, choice.value)"
                            />
                            <span
                                class="inline-flex min-w-24 items-center justify-center rounded-lg border border-[#eceee6] px-5 py-2.5 text-sm font-bold text-[#4b6074] transition peer-checked:border-[#7bc043] peer-checked:bg-[#7bc043] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#7bc043]/40 hover:border-[#7bc043]"
                            >
                                {{ choice.label }}
                            </span>
                        </label>
                    </div>
                </fieldset>
            </li>
        </ol>

        <div ref="resultRef" class="mt-6 scroll-mt-28">
            <div
                v-if="isComplete"
                class="overflow-hidden rounded-2xl border border-[#7bc043]/40 bg-white"
            >
                <div
                    class="flex flex-wrap items-baseline gap-x-4 gap-y-1 bg-[#0b2545] px-7 py-6 text-white lg:px-9"
                >
                    <p class="text-4xl font-black tracking-tight md:text-5xl">
                        {{ score
                        }}<span class="text-2xl text-white/50">/20</span>
                    </p>
                    <p
                        class="text-lg font-black tracking-tight text-[#7bc043] md:text-xl"
                    >
                        {{ band.title }}
                    </p>
                </div>
                <div class="px-7 py-7 lg:px-9 lg:py-8">
                    <p class="text-sm leading-7 text-[#33475b] md:text-base">
                        {{ band.text }}
                    </p>
                    <div
                        class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center"
                    >
                        <a
                            :href="bandCta.href"
                            :download="bandCta.download ? '' : undefined"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        >
                            {{ bandCta.label }}
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </a>
                        <Link
                            :href="savingsCalculator.url()"
                            class="inline-flex items-center justify-center gap-2 rounded-md border border-[#dfe4e9] px-6 py-3.5 text-sm font-bold text-[#0b2545] transition hover:border-[#7bc043] hover:text-[#7bc043]"
                        >
                            Estimate My Savings
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 px-2 py-3.5 text-sm font-bold text-[#7d8a9a] transition hover:text-[#0b2545]"
                            @click="retake"
                        >
                            <RotateCcw class="h-4 w-4" />
                            Retake
                        </button>
                    </div>

                    <ToolResultsCapture
                        :token="usageToken"
                        label="Email me my readiness results"
                    />
                </div>
            </div>
            <p
                v-else
                class="rounded-xl border border-dashed border-[#dfe4e9] bg-white px-6 py-8 text-center text-sm text-[#7d8a9a]"
            >
                Answer all {{ readinessQuestions.length }} questions to see your
                readiness score.
            </p>
        </div>
    </div>
</template>
