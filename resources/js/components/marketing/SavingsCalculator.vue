<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';
import { store as logToolUsage } from '@/actions/App/Http/Controllers/ToolUsageController';
import ToolResultsCapture from '@/components/marketing/ToolResultsCapture.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import { rememberToolToken, tokenFrom } from '@/lib/toolUsage';
import { contact } from '@/routes';

const props = withDefaults(defineProps<{ consultationHref?: string }>(), {
    consultationHref: '',
});

const consultationLink = computed(
    () => props.consultationHref || `${contact.url()}#consultation`,
);

const role = ref('');
const wage = ref<number | null>(28);
/** A U.S. wage is quoted either way, and guessing wrong changes the answer by 2000x. */
const wageBasis = ref<'hour' | 'year'>('hour');
const hoursPerWeek = ref<number | null>(40);
const payrollTaxPercent = ref<number | null>(10);
const benefitsCost = ref<number | null>(9000);
const recruitingCost = ref<number | null>(4000);
const corePathRate = ref<number | null>(12);
const employeeCount = ref<number | null>(1);

/** Treats a blank field as zero rather than as NaN spreading through the sums. */
const num = (value: number | null): number =>
    typeof value === 'number' && Number.isFinite(value) ? value : 0;

const annualHours = computed(() => num(hoursPerWeek.value) * 52);

const baseSalary = computed(() =>
    wageBasis.value === 'hour'
        ? num(wage.value) * annualHours.value
        : num(wage.value),
);

const usCostPerEmployee = computed(
    () =>
        baseSalary.value * (1 + num(payrollTaxPercent.value) / 100) +
        num(benefitsCost.value) +
        num(recruitingCost.value),
);

const seats = computed(() => Math.max(num(employeeCount.value), 0));

const usCost = computed(() => usCostPerEmployee.value * seats.value);

const offshoreCost = computed(
    () => num(corePathRate.value) * annualHours.value * seats.value,
);

const annualSavings = computed(() => usCost.value - offshoreCost.value);

const monthlySavings = computed(() => annualSavings.value / 12);

const savingsPercent = computed(() =>
    usCost.value > 0 ? (annualSavings.value / usCost.value) * 100 : 0,
);

const money = (value: number): string =>
    value.toLocaleString('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    });

const TOOL = 'savings_calculator';

const usageToken = ref<string | null>(null);

type SavingsLog = {
    tool: string;
    token: string | null;
    estimated_annual_savings: number;
    results: {
        role: string;
        wage: number;
        wage_basis: string;
        hours_per_week: number;
        payroll_tax_percent: number;
        benefits_cost: number;
        recruiting_cost: number;
        corepath_rate: number;
        employees: number;
        us_cost: number;
        offshore_cost: number;
        savings_percent: number;
    };
};

const log = useHttp<SavingsLog>({
    tool: TOOL,
    token: null,
    estimated_annual_savings: 0,
    results: {
        role: '',
        wage: 0,
        wage_basis: 'hour',
        hours_per_week: 0,
        payroll_tax_percent: 0,
        benefits_cost: 0,
        recruiting_cost: 0,
        corepath_rate: 0,
        employees: 0,
        us_cost: 0,
        offshore_cost: 0,
        savings_percent: 0,
    },
});

/**
 * Record what was modelled. Anonymous, and debounced: this fires once the
 * numbers stop changing rather than on every keystroke.
 */
function recordRun(): void {
    log.token = usageToken.value;
    log.estimated_annual_savings = Math.round(annualSavings.value);
    log.results = {
        role: role.value,
        wage: num(wage.value),
        wage_basis: wageBasis.value,
        hours_per_week: num(hoursPerWeek.value),
        payroll_tax_percent: num(payrollTaxPercent.value),
        benefits_cost: num(benefitsCost.value),
        recruiting_cost: num(recruitingCost.value),
        corepath_rate: num(corePathRate.value),
        employees: seats.value,
        us_cost: Math.round(usCost.value),
        offshore_cost: Math.round(offshoreCost.value),
        savings_percent: Math.round(savingsPercent.value),
    };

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

let logTimer: ReturnType<typeof setTimeout> | null = null;

// Only after the visitor changes something: the defaults on their own say
// nothing about what anyone was actually pricing.
watch(
    [
        role,
        wage,
        wageBasis,
        hoursPerWeek,
        payrollTaxPercent,
        benefitsCost,
        recruitingCost,
        corePathRate,
        employeeCount,
    ],
    () => {
        if (logTimer) {
            clearTimeout(logTimer);
        }

        logTimer = setTimeout(recordRun, 1500);
    },
);

onUnmounted(() => {
    if (logTimer) {
        clearTimeout(logTimer);
    }
});

const results = computed(() => [
    {
        label: 'Estimated annual U.S. employment cost',
        value: money(usCost.value),
        tone: 'plain' as const,
    },
    {
        label: 'Estimated annual offshore staffing cost',
        value: money(offshoreCost.value),
        tone: 'plain' as const,
    },
    {
        label: 'Estimated annual savings',
        value: money(annualSavings.value),
        tone: 'headline' as const,
    },
    {
        label: 'Estimated monthly savings',
        value: money(monthlySavings.value),
        tone: 'plain' as const,
    },
    {
        label: 'Estimated savings percentage',
        value: `${savingsPercent.value.toFixed(0)}%`,
        tone: 'plain' as const,
    },
]);
</script>

<template>
    <div class="grid gap-6 lg:grid-cols-[1.15fr_1fr] lg:gap-8">
        <!-- INPUTS -->
        <div class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-9">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="calc-role" :class="publicLabelClass">
                        Role or Job Title
                    </label>
                    <input
                        id="calc-role"
                        v-model="role"
                        type="text"
                        placeholder="Construction estimator"
                        :class="publicFieldClass"
                    />
                </div>

                <div>
                    <label for="calc-wage" :class="publicLabelClass">
                        U.S. Hourly Wage or Annual Salary
                    </label>
                    <input
                        id="calc-wage"
                        v-model.number="wage"
                        type="number"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        :class="publicFieldClass"
                    />
                </div>
                <div>
                    <label for="calc-basis" :class="publicLabelClass">
                        Quoted as
                    </label>
                    <select
                        id="calc-basis"
                        v-model="wageBasis"
                        :class="publicFieldClass"
                    >
                        <option value="hour">Per hour</option>
                        <option value="year">Per year</option>
                    </select>
                </div>

                <div>
                    <label for="calc-hours" :class="publicLabelClass">
                        Expected Hours per Week
                    </label>
                    <input
                        id="calc-hours"
                        v-model.number="hoursPerWeek"
                        type="number"
                        min="1"
                        max="80"
                        inputmode="numeric"
                        :class="publicFieldClass"
                    />
                </div>
                <div>
                    <label for="calc-tax" :class="publicLabelClass">
                        Employer Payroll Tax Percentage
                    </label>
                    <input
                        id="calc-tax"
                        v-model.number="payrollTaxPercent"
                        type="number"
                        min="0"
                        max="100"
                        step="0.1"
                        inputmode="decimal"
                        :class="publicFieldClass"
                    />
                </div>

                <div>
                    <label for="calc-benefits" :class="publicLabelClass">
                        Estimated Annual Benefits Cost
                    </label>
                    <input
                        id="calc-benefits"
                        v-model.number="benefitsCost"
                        type="number"
                        min="0"
                        inputmode="decimal"
                        :class="publicFieldClass"
                    />
                </div>
                <div>
                    <label for="calc-recruiting" :class="publicLabelClass">
                        Recruiting and Onboarding Cost
                    </label>
                    <input
                        id="calc-recruiting"
                        v-model.number="recruitingCost"
                        type="number"
                        min="0"
                        inputmode="decimal"
                        :class="publicFieldClass"
                    />
                    <p class="mt-2 text-xs text-[#7d8a9a]">
                        Counted once against the first year.
                    </p>
                </div>

                <div>
                    <label for="calc-rate" :class="publicLabelClass">
                        Estimated CorePathBPO Hourly Rate
                    </label>
                    <input
                        id="calc-rate"
                        v-model.number="corePathRate"
                        type="number"
                        min="0"
                        step="0.5"
                        inputmode="decimal"
                        :class="publicFieldClass"
                    />
                    <p class="mt-2 text-xs text-[#7d8a9a]">
                        Typically $8–$15, all-in.
                    </p>
                </div>
                <div>
                    <label for="calc-count" :class="publicLabelClass">
                        Number of Offshore Employees
                    </label>
                    <input
                        id="calc-count"
                        v-model.number="employeeCount"
                        type="number"
                        min="1"
                        max="500"
                        inputmode="numeric"
                        :class="publicFieldClass"
                    />
                </div>
            </div>
        </div>

        <!-- RESULTS -->
        <div class="flex flex-col gap-5">
            <div
                class="overflow-hidden rounded-2xl border border-[#eceee6] bg-white"
            >
                <div class="bg-[#0b2545] px-7 py-5 text-white">
                    <p
                        class="text-xs font-bold tracking-wider text-white/60 uppercase"
                    >
                        Your estimate
                    </p>
                    <p class="mt-1 text-lg font-black tracking-tight">
                        {{ role || 'This role' }}
                        <span v-if="seats > 1" class="text-white/60"
                            >× {{ seats }}</span
                        >
                    </p>
                </div>
                <dl class="divide-y divide-[#eceee6]">
                    <div
                        v-for="result in results"
                        :key="result.label"
                        :class="[
                            'flex items-baseline justify-between gap-4 px-7 py-4',
                            result.tone === 'headline' ? 'bg-[#edf7e8]' : '',
                        ]"
                    >
                        <dt class="text-sm leading-6 text-[#4b6074]">
                            {{ result.label }}
                        </dt>
                        <dd
                            :class="[
                                'font-black whitespace-nowrap tabular-nums',
                                result.tone === 'headline'
                                    ? 'text-xl text-[#0b2545] md:text-2xl'
                                    : 'text-base text-[#0b2545]',
                            ]"
                        >
                            {{ result.value }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl bg-[#0b2545] px-7 py-7 text-white">
                <h3 class="text-xl font-black tracking-tight">
                    Want a More Accurate Cost Comparison?
                </h3>
                <p class="mt-3 text-sm leading-7 text-white/75">
                    Schedule a free consultation, and we’ll prepare a
                    role-specific staffing estimate based on your
                    responsibilities, schedule, and experience requirements.
                </p>
                <a
                    :href="consultationLink"
                    class="group mt-6 inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                >
                    Request a Customized Estimate
                    <ArrowRight
                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                    />
                </a>
            </div>

            <ToolResultsCapture
                :token="usageToken"
                label="Email me this estimate"
            />

            <p class="text-xs leading-6 text-[#7d8a9a]">
                Estimates are for planning purposes only. Actual pricing and
                savings depend on the role, required experience, work schedule,
                benefits, technology, and service requirements.
            </p>
        </div>
    </div>
</template>
