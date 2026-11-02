<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import { store as storeLead } from '@/actions/App/Http/Controllers/TradeShowController';
import InputError from '@/components/InputError.vue';
import StaffingArrangementField from '@/components/marketing/StaffingArrangementField.vue';
import { publicFieldClass, publicLabelClass } from '@/lib/forms';
import type { Choice } from '@/lib/forms';
import { toolTokens } from '@/lib/toolUsage';

type Tab = { tab: string; heading: string; text: string; submit: string };

const props = defineProps<{
    /** The copy for each way to meet, keyed by its value. */
    tabs: Record<string, Tab>;
    /** The ways to meet still on offer: no booth once the show has closed. */
    meetingOptions: Choice[];
    /** The roles named on the page, offered as a pick-list. */
    roles: string[];
    engagementTypes: Choice[];
}>();

/** Which tab is open; the page's buttons switch it before opening the form. */
const meeting = defineModel<string>('meeting', { required: true });

const emit = defineEmits<{ sent: [] }>();

/**
 * Short on purpose: it is filled in on a phone at the booth, or by somebody
 * who walked past one. A call request goes on to the booking calendar.
 */
const form = useForm({
    name: '',
    email: '',
    company: '',
    position_wanted: '',
    engagement_type: 'not_sure',
    meeting: meeting.value,
    tool_tokens: [] as string[],
});

watch(meeting, (value) => (form.meeting = value));

const current = computed(() => props.tabs[meeting.value]);

const submit = () => {
    form.tool_tokens = toolTokens();

    form.submit(storeLead(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'email', 'company', 'position_wanted');
            emit('sent');
        },
    });
};
</script>

<template>
    <div class="rounded-2xl border border-[#eceee6] bg-white p-7 lg:p-10">
        <div
            v-if="meetingOptions.length > 1"
            role="tablist"
            class="mb-8 grid grid-cols-2 gap-1 rounded-full bg-[#f3f5f1] p-1"
        >
            <button
                v-for="option in meetingOptions"
                :key="option.value"
                type="button"
                role="tab"
                :aria-selected="meeting === option.value"
                :class="[
                    'rounded-full px-4 py-2.5 text-sm font-bold transition',
                    meeting === option.value
                        ? 'bg-white text-[#0b2545] shadow-sm'
                        : 'text-[#7d8a9a] hover:text-[#0b2545]',
                ]"
                @click="meeting = option.value"
            >
                {{ tabs[option.value].tab }}
            </button>
        </div>

        <h2
            class="text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
        >
            {{ current.heading }}
        </h2>
        <p class="mt-3 max-w-2xl text-sm leading-7 text-[#4b6074]">
            {{ current.text }}
        </p>

        <form class="mt-8 space-y-5" novalidate @submit.prevent="submit">
            <div>
                <label for="ts-name" :class="publicLabelClass">
                    Full Name*
                </label>
                <input
                    id="ts-name"
                    v-model="form.name"
                    type="text"
                    autocomplete="name"
                    required
                    placeholder="Your full name"
                    :class="publicFieldClass"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="ts-email" :class="publicLabelClass">
                        Business Email*
                    </label>
                    <input
                        id="ts-email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        placeholder="you@company.com"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>
                <div>
                    <label for="ts-company" :class="publicLabelClass">
                        Company Name*
                    </label>
                    <input
                        id="ts-company"
                        v-model="form.company"
                        type="text"
                        autocomplete="organization"
                        required
                        placeholder="Your construction company"
                        :class="publicFieldClass"
                    />
                    <InputError class="mt-2" :message="form.errors.company" />
                </div>
            </div>
            <div>
                <label for="ts-role" :class="publicLabelClass">
                    Which role are you interested in?
                </label>
                <select
                    id="ts-role"
                    v-model="form.position_wanted"
                    :class="publicFieldClass"
                >
                    <option value="">Select a role</option>
                    <option v-for="role in roles" :key="role" :value="role">
                        {{ role }}
                    </option>
                    <option value="Another role">Another role</option>
                </select>
                <InputError
                    class="mt-2"
                    :message="form.errors.position_wanted"
                />
            </div>

            <StaffingArrangementField
                v-model="form.engagement_type"
                :options="engagementTypes"
                :error="form.errors.engagement_type"
            />
            <InputError :message="form.errors.meeting" />

            <div class="space-y-4 border-t border-[#eceee6] pt-6">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="group inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                >
                    {{ form.processing ? 'Sending…' : current.submit }}
                    <Send
                        class="h-4 w-4 transition group-hover:translate-x-0.5"
                    />
                </button>
                <p class="text-xs leading-6 text-[#7d8a9a]">
                    By submitting this form, you agree that CorePathBPO may
                    contact you regarding your inquiry. We respect your privacy
                    and will not sell your information.
                </p>
            </div>
        </form>
    </div>
</template>
