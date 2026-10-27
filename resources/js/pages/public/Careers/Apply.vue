<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    CheckCircle2,
    ChevronRight,
    FileText,
    Paperclip,
    Pencil,
    Plus,
    RotateCcw,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import MarketingLayout from '@/layouts/MarketingLayout.vue';
import { home } from '@/routes';
import * as careers from '@/routes/careers';

type Option = { value: string; label: string };
type SourceOption = Option & { requires_detail: boolean };

const props = withDefaults(
    defineProps<{
        job: {
            title: string;
            slug: string;
            location: string | null;
            employment_type: string;
            department_name: string | null;
        };
        sources: SourceOption[];
        contactMethods: Option[];
        documentTypes: Option[];
        // The server's own ceilings, so the form states and enforces exactly
        // what the request rules will accept.
        limits: { max_file_megabytes: number; max_documents: number };
        justSubmitted?: boolean;
    }>(),
    { justSubmitted: false },
);

type ReferenceInput = {
    name: string;
    relationship: string;
    company: string;
    email: string;
    phone: string;
};

type DocumentInput = { type: string; file: File | null };

const maxFileBytes = computed(
    () => props.limits.max_file_megabytes * 1024 * 1024,
);

/**
 * Said at the moment the file is chosen rather than after it has been
 * uploaded. The server refuses an oversize attachment either way, but only one
 * of those two answers arrives before the applicant has spent their upload --
 * and on a mobile connection that difference is minutes.
 */
const oversizeMessage = computed(
    () =>
        `That file is over ${props.limits.max_file_megabytes} MB. Please attach a smaller one.`,
);

const isOversize = (file: File | null): boolean =>
    file !== null && file.size > maxFileBytes.value;

const emptyReference = (): ReferenceInput => ({
    name: '',
    relationship: '',
    company: '',
    email: '',
    phone: '',
});

const form = useForm<{
    source: string;
    source_detail: string;
    full_name: string;
    email: string;
    phone: string;
    current_address: string;
    preferred_contact: string;
    linkedin_url: string;
    portfolio_url: string;
    expected_salary: string;
    available_from: string;
    resume: File | null;
    documents: DocumentInput[];
    references: ReferenceInput[];
    certified_information_true: boolean;
    authorized_background_check: boolean;
    certified_documents_authentic: boolean;
    consented_to_communications: boolean;
    consented_to_data_privacy: boolean;
    consented_to_drug_testing: boolean;
    signature_name: string;
    website: string;
}>({
    source: '',
    source_detail: '',
    full_name: '',
    email: '',
    phone: '',
    current_address: '',
    preferred_contact: '',
    linkedin_url: '',
    portfolio_url: '',
    expected_salary: '',
    available_from: '',
    resume: null,
    documents: [],
    // The form asks for at least two, so two are offered up front rather than
    // making the applicant discover an "add" button to satisfy the rule.
    references: [emptyReference(), emptyReference()],
    certified_information_true: false,
    authorized_background_check: false,
    certified_documents_authentic: false,
    consented_to_communications: false,
    consented_to_data_privacy: false,
    consented_to_drug_testing: false,
    signature_name: '',
    website: '',
});

const STEPS = [
    { label: 'Position', heading: 'Position applied for' },
    { label: 'About you', heading: 'Applicant information' },
    { label: 'Documents', heading: 'Resume and supporting documents' },
    { label: 'References', heading: 'Professional references' },
    { label: 'Review & sign', heading: 'Declarations and signature' },
];

const step = ref(0);
const isLastStep = computed(() => step.value === STEPS.length - 1);

const declarations = [
    {
        key: 'certified_information_true' as const,
        title: 'Applicant declaration',
        body: 'I voluntarily submit this Employment Application to express my interest in the position above. I certify that all information in this application, together with my resume and supporting documents, is true, complete, and accurate to the best of my knowledge. I understand that any false statement, omission, concealment, or material misrepresentation may result in rejection of my application or, if employed, disciplinary action up to and including termination. Submission of this application does not constitute an offer of employment.',
    },
    {
        key: 'authorized_background_check' as const,
        title: 'Authorization for background verification',
        body: 'I authorize the Company and its authorized representatives to verify information relevant to my application, including previous employment, educational qualifications, professional references, licenses and certifications, employment eligibility, and other information reasonably necessary to evaluate my qualifications. I authorize my former employers, educational institutions, references, and other relevant organizations to disclose such information. This authorization remains valid throughout the recruitment process unless withdrawn in writing where permitted by law.',
    },
    {
        key: 'certified_documents_authentic' as const,
        title: 'Certification of original documents',
        body: 'I certify that all resumes, certificates, licenses, transcripts, identification documents, and other records submitted with this application are authentic, complete, and unaltered. I understand that submitting falsified, altered, forged, or misleading documents may result in immediate disqualification, or termination if discovered after hiring, without prejudice to any legal remedies available to the Company.',
    },
    {
        key: 'consented_to_communications' as const,
        title: 'Consent to recruitment communications',
        body: 'I authorize the Company to contact me about this application through my preferred method of contact. I understand that interview invitations, assessments, recruitment updates, document requests, job offers, onboarding instructions, and other employment-related communications may be sent through these channels, and that it is my responsibility to monitor them and to notify the Company of any change to my contact information.',
    },
    {
        key: 'consented_to_data_privacy' as const,
        title: 'Data privacy consent',
        body: 'I consent to the collection, processing, storage, use, and retention of my personal information for recruitment, employment evaluation, and related legitimate business purposes, in accordance with applicable data privacy laws and Company policies.',
    },
    {
        key: 'consented_to_drug_testing' as const,
        title: 'Drug testing consent',
        body: 'I acknowledge and agree that, as part of the Company’s commitment to maintaining a safe and drug-free workplace and in accordance with applicable laws and regulations, I am required to undergo a drug test as a pre-employment requirement and annually thereafter, in accordance with Company policy.\n\nI authorize the Company and its authorized/accredited testing facility to conduct the required drug testing and process the results for legitimate employment and workplace safety purposes. I understand that testing shall be conducted confidentially and in accordance with applicable laws and prescribed procedures.',
    },
];

/**
 * Which step owns each field. Used to send the applicant back to the step that
 * actually contains a server-side error instead of leaving them on the
 * signature page wondering what went wrong.
 */
const STEP_OF_FIELD: Record<string, number> = {
    source: 0,
    source_detail: 0,
    full_name: 1,
    email: 1,
    phone: 1,
    current_address: 1,
    preferred_contact: 1,
    linkedin_url: 1,
    portfolio_url: 1,
    expected_salary: 1,
    available_from: 1,
    resume: 2,
    documents: 2,
    references: 3,
    certified_information_true: 4,
    authorized_background_check: 4,
    certified_documents_authentic: 4,
    consented_to_communications: 4,
    consented_to_data_privacy: 4,
    consented_to_drug_testing: 4,
    signature_name: 4,
};

const clientErrors = ref<Record<string, string>>({});

const errorFor = (field: string): string | undefined =>
    clientErrors.value[field] ??
    (form.errors as Record<string, string | undefined>)[field];

const selectedSource = computed(() =>
    props.sources.find((source) => source.value === form.source),
);

const today = new Date().toISOString().slice(0, 10);

/**
 * Per-step checks so a mistake surfaces on the step that caused it. The server
 * revalidates everything on submit -- this only saves the applicant from
 * reaching step five before being told step one was incomplete.
 */
const validateStep = (index: number): boolean => {
    const errors: Record<string, string> = {};

    if (index === 0) {
        if (!form.source) {
            errors.source = 'Select where you found this posting.';
        }

        if (
            selectedSource.value?.requires_detail &&
            !form.source_detail.trim()
        ) {
            errors.source_detail = 'Tell us where you found it.';
        }
    }

    if (index === 1) {
        if (!form.full_name.trim()) {
            errors.full_name = 'Enter your full name.';
        }

        if (!/^\S+@\S+\.\S+$/.test(form.email)) {
            errors.email = 'Enter a valid email address.';
        }

        if (!form.phone.trim()) {
            errors.phone = 'Enter your mobile number.';
        }

        if (!form.current_address.trim()) {
            errors.current_address = 'Enter your current address.';
        }

        if (!form.preferred_contact) {
            errors.preferred_contact = 'Choose how you prefer to be contacted.';
        }

        if (!form.available_from) {
            errors.available_from = 'Enter the date you can start.';
        }
    }

    if (index === 2) {
        if (!form.resume) {
            errors.resume = 'Attach your resume as a PDF.';
        } else if (isOversize(form.resume)) {
            errors.resume = oversizeMessage.value;
        }

        form.documents.forEach((document, i) => {
            if (!document.file) {
                errors[`documents.${i}.file`] =
                    'Choose a file or remove this row.';
            } else if (isOversize(document.file)) {
                errors[`documents.${i}.file`] = oversizeMessage.value;
            }
        });
    }

    if (index === 3) {
        form.references.forEach((reference, i) => {
            if (!reference.name.trim()) {
                errors[`references.${i}.name`] = 'Enter the reference’s name.';
            }

            if (!reference.relationship.trim()) {
                errors[`references.${i}.relationship`] =
                    'How do you know this person?';
            }

            // A reference HR cannot reach is of no use to anyone.
            if (!reference.email.trim() && !reference.phone.trim()) {
                errors[`references.${i}.contact`] =
                    'Give an email address or a phone number for this reference.';
            }
        });
    }

    if (index === 4) {
        declarations.forEach((declaration) => {
            if (!form[declaration.key]) {
                errors[declaration.key] = 'You must accept this to continue.';
            }
        });

        if (!form.signature_name.trim()) {
            errors.signature_name =
                'Type your complete legal name to sign this application.';
        }
    }

    clientErrors.value = errors;

    return Object.keys(errors).length === 0;
};

// Deliberately no scrolling on a step change. Jumping to the top of the page
// on every Continue and Back is disorienting, and the sticky step indicator
// keeps the applicant's place visible without moving the viewport.
const goTo = (index: number): void => {
    step.value = index;
};

const next = (): void => {
    if (!validateStep(step.value)) {
        return;
    }

    goTo(Math.min(step.value + 1, STEPS.length - 1));
};

const back = (): void => {
    clientErrors.value = {};
    goTo(Math.max(step.value - 1, 0));
};

/**
 * Clears a client-side error as soon as the applicant fixes it. Errors are only
 * ever removed here, never added: re-running the full check on every keystroke
 * would flag an email address as invalid while it is still being typed.
 */
watch(
    () => form.data(),
    () => {
        const stale = Object.keys(clientErrors.value);

        if (stale.length === 0) {
            return;
        }

        validateStep(step.value);

        // Keep only the errors that were already on screen and still fail.
        clientErrors.value = Object.fromEntries(
            Object.entries(clientErrors.value).filter(([key]) =>
                stale.includes(key),
            ),
        );
    },
    { deep: true },
);

// Only completed steps are clickable; jumping ahead would skip validation and
// land the applicant on a step whose prerequisites are not met.
const furthestStep = ref(0);
watch(step, (value) => {
    furthestStep.value = Math.max(furthestStep.value, value);
});

const flagIfOversize = (field: string, file: File | null): void => {
    if (isOversize(file)) {
        clientErrors.value = {
            ...clientErrors.value,
            [field]: oversizeMessage.value,
        };
    }
};

const onResume = (event: Event): void => {
    form.resume = (event.target as HTMLInputElement).files?.[0] ?? null;

    flagIfOversize('resume', form.resume);
};

const onDocument = (event: Event, index: number): void => {
    form.documents[index].file =
        (event.target as HTMLInputElement).files?.[0] ?? null;

    flagIfOversize(`documents.${index}.file`, form.documents[index].file);
};

const canAddDocument = computed(
    () => form.documents.length < props.limits.max_documents,
);

const addDocument = (): void => {
    if (!canAddDocument.value) {
        return;
    }

    form.documents.push({ type: props.documentTypes[0].value, file: null });
};

const removeDocument = (index: number): void => {
    form.documents.splice(index, 1);
};

const addReference = (): void => {
    form.references.push(emptyReference());
};

const removeReference = (index: number): void => {
    form.references.splice(index, 1);
};

/* -------------------------------------------------------------------------
 * Draft autosave
 *
 * Text answers are kept in the browser so a closed tab does not cost the
 * applicant a five-step form. Files are deliberately excluded: a File cannot be
 * serialised, and re-attaching is a far smaller loss than re-typing everything.
 * ---------------------------------------------------------------------- */
const DRAFT_KEY = `corepath.application.${props.job.slug}`;
const draftRestored = ref(false);

/**
 * Files cannot be serialised, and the declarations and signature are
 * deliberately excluded too: restoring a ticked consent box would let someone
 * sign the application without ever affirmatively accepting it in that session,
 * which is exactly what the declaration is supposed to evidence.
 */
const SKIPPED_IN_DRAFT = [
    'resume',
    'documents',
    'website',
    'certified_information_true',
    'authorized_background_check',
    'certified_documents_authentic',
    'consented_to_communications',
    'consented_to_data_privacy',
    'consented_to_drug_testing',
    'signature_name',
];

const saveDraft = (): void => {
    const draft = Object.fromEntries(
        Object.entries(form.data()).filter(
            ([key]) => !SKIPPED_IN_DRAFT.includes(key),
        ),
    );

    try {
        window.localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
    } catch {
        // Private browsing or a full quota. A missing draft is not worth
        // interrupting the application over.
    }
};

const discardDraft = (): void => {
    window.localStorage.removeItem(DRAFT_KEY);
    draftRestored.value = false;
};

const startOver = (): void => {
    discardDraft();
    form.reset();
    form.references = [emptyReference(), emptyReference()];
    clientErrors.value = {};
    goTo(0);
};

onMounted(() => {
    const stored = window.localStorage.getItem(DRAFT_KEY);

    if (!stored) {
        return;
    }

    try {
        const draft = JSON.parse(stored) as Record<string, unknown>;

        Object.entries(draft).forEach(([key, value]) => {
            if (key in form.data() && !SKIPPED_IN_DRAFT.includes(key)) {
                (form as unknown as Record<string, unknown>)[key] = value;
            }
        });

        draftRestored.value = true;
    } catch {
        window.localStorage.removeItem(DRAFT_KEY);
    }
});

watch(
    () => form.data(),
    () => saveDraft(),
    { deep: true },
);

/* -------------------------------------------------------------------------
 * Confirmation
 *
 * The submission answers on this page rather than redirecting: after ten
 * minutes of form-filling, being dropped on a page you have already seen is a
 * poor acknowledgement. The dialog says it landed, then returns to the careers
 * list on its own for anyone who walks away.
 * ---------------------------------------------------------------------- */
const RETURN_AFTER_SECONDS = 15;

const secondsLeft = ref(RETURN_AFTER_SECONDS);
let countdown: ReturnType<typeof setInterval> | undefined;

const backToCareers = (): void => {
    clearInterval(countdown);
    router.visit(careers.index.url());
};

watch(
    () => props.justSubmitted,
    (submitted) => {
        if (!submitted) {
            return;
        }

        secondsLeft.value = RETURN_AFTER_SECONDS;
        countdown = setInterval(() => {
            secondsLeft.value -= 1;

            if (secondsLeft.value <= 0) {
                backToCareers();
            }
        }, 1000);
    },
    { immediate: true },
);

onUnmounted(() => clearInterval(countdown));

const submit = (): void => {
    if (!validateStep(4)) {
        return;
    }

    form.post(careers.apply(props.job.slug).url, {
        forceFormData: true,
        onSuccess: () => {
            discardDraft();
            form.reset();
        },
        onError: (errors) => {
            // Land on the earliest step that actually has a problem.
            const steps = Object.keys(errors).map(
                (field) => STEP_OF_FIELD[field.split('.')[0]] ?? 4,
            );

            goTo(Math.min(...steps));
        },
    });
};

const formatDate = (value: string): string =>
    value
        ? new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : '';

/**
 * The signature step certifies that everything above is true, so the applicant
 * is shown exactly what they are certifying before they can tick the box.
 * Optional fields left blank are dropped rather than listed as empty rows.
 */
const reviewSections = computed(() => {
    const sourceLabel = selectedSource.value
        ? selectedSource.value.requires_detail && form.source_detail
            ? `${selectedSource.value.label} — ${form.source_detail}`
            : selectedSource.value.label
        : '';

    const contactLabel =
        props.contactMethods.find(
            (method) => method.value === form.preferred_contact,
        )?.label ?? '';

    const documentLabel = (type: string): string =>
        props.documentTypes.find((option) => option.value === type)?.label ??
        type;

    return [
        {
            title: 'Position and source',
            step: 0,
            rows: [
                ['Position applying for', props.job.title],
                ['Source of job posting', sourceLabel],
            ],
        },
        {
            title: 'Applicant information',
            step: 1,
            rows: [
                ['Full name', form.full_name],
                ['Current address', form.current_address],
                ['Mobile number', form.phone],
                ['Email address', form.email],
                ['Preferred method of contact', contactLabel],
                ['Date available to start', formatDate(form.available_from)],
                ['Desired compensation', form.expected_salary],
                ['LinkedIn', form.linkedin_url],
                ['Portfolio or website', form.portfolio_url],
            ],
        },
        {
            title: 'Documents',
            step: 2,
            rows: [
                ['Resume', form.resume?.name ?? ''],
                ...form.documents.map((document): [string, string] => [
                    documentLabel(document.type),
                    document.file?.name ?? '',
                ]),
            ],
        },
        {
            title: 'References',
            step: 3,
            rows: form.references.map((reference, index): [string, string] => [
                `Reference ${index + 1}`,
                [
                    reference.name,
                    reference.relationship,
                    reference.company,
                    reference.email,
                    reference.phone,
                ]
                    .filter(Boolean)
                    .join(' · '),
            ]),
        },
    ].map((section) => ({
        ...section,
        rows: section.rows.filter(([, value]) => value),
    }));
});

const fieldClass =
    'w-full rounded-lg border border-[#eceee6] bg-white px-4 py-2.5 text-sm font-medium text-[#0b2545] placeholder-[#a5b0bd] transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/30 focus:outline-none';
const labelClass =
    'block text-xs font-bold tracking-wider text-[#4b6074] uppercase';
</script>

<template>
    <MarketingLayout
        :title="`Apply: ${job.title} | CorePathBPO`"
        :description="`Submit your Electronic Employment Application for the ${job.title} role at CorePathBPO.`"
    >
        <main class="bg-[#f5f7f9] pb-20">
            <!-- HEADER -->
            <section class="border-b border-[#eceee6] bg-white">
                <div class="mx-auto max-w-4xl px-5 pt-28 pb-8 lg:px-8 lg:pt-32">
                    <nav
                        class="flex flex-wrap items-center gap-2 text-xs font-bold tracking-wider text-[#a5b0bd] uppercase"
                        aria-label="Breadcrumb"
                    >
                        <Link
                            :href="home.url()"
                            class="transition hover:text-[#0b2545]"
                        >
                            Home
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <Link
                            :href="careers.index.url()"
                            class="transition hover:text-[#0b2545]"
                        >
                            Careers
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <Link
                            :href="careers.show.url(job.slug)"
                            class="transition hover:text-[#0b2545]"
                        >
                            {{ job.title }}
                        </Link>
                        <ChevronRight class="h-3 w-3" />
                        <span class="text-[#0b2545]">Apply</span>
                    </nav>

                    <p
                        class="mt-6 text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        Electronic Employment Application
                    </p>
                    <h1
                        class="mt-2 text-3xl font-black tracking-tight text-[#0b2545] md:text-4xl"
                    >
                        {{ job.title }}
                    </h1>
                    <p class="mt-2 text-sm text-[#4b6074]">
                        {{ job.employment_type }}
                        <template v-if="job.location">
                            · {{ job.location }}
                        </template>
                        <template v-if="job.department_name">
                            · {{ job.department_name }}
                        </template>
                    </p>
                </div>
            </section>

            <!-- STEP INDICATOR -->
            <section
                class="sticky top-0 z-30 border-b border-[#eceee6] bg-white/95 backdrop-blur"
            >
                <div class="mx-auto max-w-4xl px-5 py-4 lg:px-8">
                    <ol class="flex items-start gap-1 sm:gap-2">
                        <li
                            v-for="(item, index) in STEPS"
                            :key="item.label"
                            class="flex flex-1"
                        >
                            <!-- Stacked on small screens so the label survives
                                 rather than being hidden: a numbered dot with no
                                 name tells the applicant nothing about what is
                                 left to fill in. -->
                            <button
                                type="button"
                                :disabled="index > furthestStep"
                                :aria-current="
                                    index === step ? 'step' : undefined
                                "
                                class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-lg px-1 py-1 text-center transition enabled:hover:bg-[#f5f7f9] disabled:cursor-not-allowed sm:flex-row sm:gap-2 sm:text-left"
                                @click="goTo(index)"
                            >
                                <span
                                    class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-black transition"
                                    :class="
                                        index < step
                                            ? 'bg-[#7bc043] text-white'
                                            : index === step
                                              ? 'bg-[#0b2545] text-white'
                                              : 'bg-[#eceee6] text-[#a5b0bd]'
                                    "
                                >
                                    <Check
                                        v-if="index < step"
                                        class="h-4 w-4"
                                    />
                                    <template v-else>{{ index + 1 }}</template>
                                </span>
                                <span
                                    class="text-[0.625rem] leading-tight font-bold text-balance sm:truncate sm:text-xs"
                                    :class="
                                        index <= step
                                            ? 'text-[#0b2545]'
                                            : 'text-[#a5b0bd]'
                                    "
                                >
                                    {{ item.label }}
                                </span>
                            </button>
                        </li>
                    </ol>
                </div>
            </section>

            <div class="mx-auto max-w-4xl px-5 lg:px-8">
                <!-- DRAFT NOTICE -->
                <div
                    v-if="draftRestored"
                    class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#7bc043]/40 bg-[#edf7e8] px-4 py-3"
                >
                    <p class="text-sm font-medium text-[#0b2545]">
                        We restored what you filled in earlier on this device.
                    </p>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-[#4b6074] underline-offset-2 hover:text-[#0b2545] hover:underline"
                        @click="startOver"
                    >
                        <RotateCcw class="h-3.5 w-3.5" />
                        Start over
                    </button>
                </div>

                <form
                    class="mt-6 rounded-2xl border border-[#eceee6] bg-white p-6 lg:p-9"
                    novalidate
                    @submit.prevent="isLastStep ? submit() : next()"
                >
                    <!-- Honeypot: hidden from people, tempting to bots. -->
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input
                            id="website"
                            v-model="form.website"
                            type="text"
                            tabindex="-1"
                            autocomplete="off"
                        />
                    </div>

                    <p
                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                    >
                        Step {{ step + 1 }} of {{ STEPS.length }}
                    </p>
                    <h2
                        class="mt-2 text-xl font-black tracking-tight text-[#0b2545] md:text-2xl"
                    >
                        {{ STEPS[step].heading }}
                    </h2>

                    <!-- STEP 1: POSITION -->
                    <div v-if="step === 0" class="mt-7 space-y-7">
                        <div class="rounded-xl bg-[#f5f7f9] p-4">
                            <p :class="labelClass">Position applying for</p>
                            <p
                                class="mt-1.5 text-base font-black text-[#0b2545]"
                            >
                                {{ job.title }}
                            </p>
                        </div>

                        <fieldset>
                            <legend :class="labelClass">
                                Source of job posting
                            </legend>
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                <!-- The native control is kept for keyboard and
                                     screen-reader users but hidden: the card's
                                     own selected state is the visual answer. -->
                                <label
                                    v-for="option in sources"
                                    :key="option.value"
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm font-bold transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#7bc043]/40"
                                    :class="
                                        form.source === option.value
                                            ? 'border-[#7bc043] bg-[#edf7e8] text-[#0b2545]'
                                            : 'border-[#eceee6] text-[#4b6074] hover:border-[#c8d4c0]'
                                    "
                                >
                                    <input
                                        v-model="form.source"
                                        type="radio"
                                        name="source"
                                        :value="option.value"
                                        class="sr-only"
                                    />
                                    {{ option.label }}
                                    <Check
                                        v-if="form.source === option.value"
                                        class="h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                </label>
                            </div>
                            <InputError
                                class="mt-2"
                                :message="errorFor('source')"
                            />
                        </fieldset>

                        <div v-if="selectedSource?.requires_detail">
                            <label for="source_detail" :class="labelClass">
                                Please specify
                            </label>
                            <input
                                id="source_detail"
                                v-model="form.source_detail"
                                type="text"
                                class="mt-2"
                                :class="fieldClass"
                                placeholder="Where did you hear about this role?"
                            />
                            <InputError
                                class="mt-2"
                                :message="errorFor('source_detail')"
                            />
                        </div>
                    </div>

                    <!-- STEP 2: APPLICANT -->
                    <div v-if="step === 1" class="mt-7 space-y-6">
                        <div class="grid gap-6 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="full_name" :class="labelClass">
                                    Full name
                                </label>
                                <input
                                    id="full_name"
                                    v-model="form.full_name"
                                    type="text"
                                    autocomplete="name"
                                    class="mt-2"
                                    :class="fieldClass"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('full_name')"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label
                                    for="current_address"
                                    :class="labelClass"
                                >
                                    Current address
                                </label>
                                <textarea
                                    id="current_address"
                                    v-model="form.current_address"
                                    rows="2"
                                    autocomplete="street-address"
                                    class="mt-2"
                                    :class="fieldClass"
                                ></textarea>
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('current_address')"
                                />
                            </div>

                            <div>
                                <label for="phone" :class="labelClass">
                                    Mobile number
                                </label>
                                <input
                                    id="phone"
                                    v-model="form.phone"
                                    type="tel"
                                    autocomplete="tel"
                                    class="mt-2"
                                    :class="fieldClass"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('phone')"
                                />
                            </div>

                            <div>
                                <label for="email" :class="labelClass">
                                    Personal email address
                                </label>
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    autocomplete="email"
                                    class="mt-2"
                                    :class="fieldClass"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('email')"
                                />
                            </div>
                        </div>

                        <fieldset>
                            <legend :class="labelClass">
                                Preferred method of contact
                            </legend>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <label
                                    v-for="method in contactMethods"
                                    :key="method.value"
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 text-sm font-bold transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#7bc043]/40"
                                    :class="
                                        form.preferred_contact === method.value
                                            ? 'border-[#7bc043] bg-[#edf7e8] text-[#0b2545]'
                                            : 'border-[#eceee6] text-[#4b6074] hover:border-[#c8d4c0]'
                                    "
                                >
                                    <input
                                        v-model="form.preferred_contact"
                                        type="radio"
                                        name="preferred_contact"
                                        :value="method.value"
                                        class="sr-only"
                                    />
                                    {{ method.label }}
                                    <Check
                                        v-if="
                                            form.preferred_contact ===
                                            method.value
                                        "
                                        class="h-4 w-4 shrink-0 text-[#7bc043]"
                                    />
                                </label>
                            </div>
                            <InputError
                                class="mt-2"
                                :message="errorFor('preferred_contact')"
                            />
                        </fieldset>

                        <div class="grid gap-6 sm:grid-cols-2">
                            <div>
                                <label for="available_from" :class="labelClass">
                                    Date available to start
                                </label>
                                <input
                                    id="available_from"
                                    v-model="form.available_from"
                                    type="date"
                                    :min="today"
                                    class="mt-2"
                                    :class="fieldClass"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('available_from')"
                                />
                            </div>

                            <div>
                                <label
                                    for="expected_salary"
                                    :class="labelClass"
                                >
                                    Desired compensation
                                    <span class="font-medium normal-case">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    id="expected_salary"
                                    v-model="form.expected_salary"
                                    type="text"
                                    class="mt-2"
                                    :class="fieldClass"
                                    placeholder="e.g. 45,000"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('expected_salary')"
                                />
                            </div>

                            <div>
                                <label for="linkedin_url" :class="labelClass">
                                    LinkedIn
                                    <span class="font-medium normal-case">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    id="linkedin_url"
                                    v-model="form.linkedin_url"
                                    type="url"
                                    class="mt-2"
                                    :class="fieldClass"
                                    placeholder="https://linkedin.com/in/…"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('linkedin_url')"
                                />
                            </div>

                            <div>
                                <label for="portfolio_url" :class="labelClass">
                                    Portfolio or website
                                    <span class="font-medium normal-case">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    id="portfolio_url"
                                    v-model="form.portfolio_url"
                                    type="url"
                                    class="mt-2"
                                    :class="fieldClass"
                                    placeholder="https://…"
                                />
                                <InputError
                                    class="mt-2"
                                    :message="errorFor('portfolio_url')"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: DOCUMENTS -->
                    <div v-if="step === 2" class="mt-7 space-y-7">
                        <div>
                            <label for="resume" :class="labelClass">
                                Resume / curriculum vitae — PDF, required
                            </label>
                            <label
                                for="resume"
                                class="mt-2 flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed px-5 py-6 transition"
                                :class="
                                    form.resume
                                        ? 'border-[#7bc043] bg-[#edf7e8]'
                                        : 'border-[#dfe4ea] bg-[#f9fafb] hover:border-[#7bc043]'
                                "
                            >
                                <component
                                    :is="form.resume ? FileText : Upload"
                                    class="h-6 w-6 shrink-0 text-[#7bc043]"
                                />
                                <span class="min-w-0">
                                    <span
                                        class="block truncate text-sm font-bold text-[#0b2545]"
                                    >
                                        {{
                                            form.resume
                                                ? form.resume.name
                                                : 'Choose your resume'
                                        }}
                                    </span>
                                    <span class="block text-xs text-[#7d8a9a]">
                                        PDF only, up to
                                        {{ limits.max_file_megabytes }} MB
                                    </span>
                                </span>
                            </label>
                            <input
                                id="resume"
                                type="file"
                                accept="application/pdf"
                                class="sr-only"
                                @change="onResume"
                            />
                            <InputError
                                class="mt-2"
                                :message="errorFor('resume')"
                            />
                        </div>

                        <div>
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <p :class="labelClass">
                                    Supporting documents (optional)
                                </p>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-md border border-[#eceee6] px-3 py-1.5 text-xs font-bold text-[#0b2545] transition hover:border-[#7bc043] hover:bg-[#edf7e8] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-[#eceee6] disabled:hover:bg-transparent"
                                    :disabled="!canAddDocument"
                                    :title="
                                        canAddDocument
                                            ? undefined
                                            : `You may attach up to ${limits.max_documents} supporting documents.`
                                    "
                                    @click="addDocument"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    Add document
                                </button>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-[#4b6074]">
                                Cover letter, certifications or professional
                                licenses, transcript of records, portfolio, or
                                anything else you would like us to see.
                            </p>
                            <p class="mt-1 text-xs text-[#7d8a9a]">
                                PDF, Word, JPG or PNG — up to
                                {{ limits.max_file_megabytes }} MB each,
                                {{ limits.max_documents }} documents maximum.
                            </p>

                            <p
                                v-if="form.documents.length === 0"
                                class="mt-4 rounded-lg bg-[#f5f7f9] px-4 py-3 text-sm text-[#7d8a9a]"
                            >
                                No supporting documents attached.
                            </p>

                            <div
                                v-for="(document, index) in form.documents"
                                :key="index"
                                class="mt-3 rounded-xl border border-[#eceee6] p-4"
                            >
                                <div
                                    class="grid gap-3 sm:grid-cols-[1fr_1.4fr_auto]"
                                >
                                    <select
                                        v-model="document.type"
                                        :aria-label="`Document ${index + 1} type`"
                                        :class="fieldClass"
                                    >
                                        <option
                                            v-for="option in documentTypes"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </option>
                                    </select>

                                    <label
                                        class="flex cursor-pointer items-center gap-2 rounded-lg border border-[#eceee6] px-4 py-2.5 text-sm font-medium text-[#4b6074] transition hover:border-[#7bc043]"
                                    >
                                        <Paperclip
                                            class="h-4 w-4 shrink-0 text-[#7bc043]"
                                        />
                                        <span class="truncate">
                                            {{
                                                document.file
                                                    ? document.file.name
                                                    : 'Choose file'
                                            }}
                                        </span>
                                        <input
                                            type="file"
                                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                            class="sr-only"
                                            @change="onDocument($event, index)"
                                        />
                                    </label>

                                    <button
                                        type="button"
                                        class="inline-flex items-center justify-center rounded-lg border border-[#eceee6] px-3 py-2.5 text-[#7d8a9a] transition hover:border-red-300 hover:text-red-600"
                                        :aria-label="`Remove document ${index + 1}`"
                                        @click="removeDocument(index)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                                <InputError
                                    class="mt-2"
                                    :message="
                                        errorFor(`documents.${index}.file`)
                                    "
                                />
                            </div>
                        </div>

                        <p
                            class="rounded-xl bg-[#f5f7f9] px-4 py-3 text-sm leading-6 text-[#4b6074]"
                        >
                            All uploaded documents form part of this employment
                            application.
                        </p>
                    </div>

                    <!-- STEP 4: REFERENCES -->
                    <div v-if="step === 3" class="mt-7 space-y-5">
                        <p class="text-sm leading-6 text-[#4b6074]">
                            Provide at least two professional references. A
                            former supervisor or manager is ideal. Each one
                            needs an email address or a phone number so our
                            recruitment team can reach them.
                        </p>

                        <div
                            v-for="(reference, index) in form.references"
                            :key="index"
                            class="rounded-xl border border-[#eceee6] p-5"
                        >
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <p class="text-sm font-black text-[#0b2545]">
                                    Reference {{ index + 1 }}
                                </p>
                                <button
                                    v-if="form.references.length > 2"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7d8a9a] transition hover:text-red-600"
                                    @click="removeReference(index)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    Remove
                                </button>
                            </div>

                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        :for="`reference_name_${index}`"
                                        :class="labelClass"
                                    >
                                        Name
                                    </label>
                                    <input
                                        :id="`reference_name_${index}`"
                                        v-model="reference.name"
                                        type="text"
                                        class="mt-2"
                                        :class="fieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            errorFor(`references.${index}.name`)
                                        "
                                    />
                                </div>

                                <div>
                                    <label
                                        :for="`reference_relationship_${index}`"
                                        :class="labelClass"
                                    >
                                        Relationship
                                    </label>
                                    <input
                                        :id="`reference_relationship_${index}`"
                                        v-model="reference.relationship"
                                        type="text"
                                        class="mt-2"
                                        :class="fieldClass"
                                        placeholder="e.g. Former Supervisor"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            errorFor(
                                                `references.${index}.relationship`,
                                            )
                                        "
                                    />
                                </div>

                                <div>
                                    <label
                                        :for="`reference_company_${index}`"
                                        :class="labelClass"
                                    >
                                        Company
                                        <span class="font-medium normal-case">
                                            (optional)
                                        </span>
                                    </label>
                                    <input
                                        :id="`reference_company_${index}`"
                                        v-model="reference.company"
                                        type="text"
                                        class="mt-2"
                                        :class="fieldClass"
                                    />
                                </div>

                                <div>
                                    <label
                                        :for="`reference_email_${index}`"
                                        :class="labelClass"
                                    >
                                        Email
                                    </label>
                                    <input
                                        :id="`reference_email_${index}`"
                                        v-model="reference.email"
                                        type="email"
                                        class="mt-2"
                                        :class="fieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            errorFor(
                                                `references.${index}.email`,
                                            )
                                        "
                                    />
                                </div>

                                <div>
                                    <label
                                        :for="`reference_phone_${index}`"
                                        :class="labelClass"
                                    >
                                        Phone
                                    </label>
                                    <input
                                        :id="`reference_phone_${index}`"
                                        v-model="reference.phone"
                                        type="tel"
                                        class="mt-2"
                                        :class="fieldClass"
                                    />
                                    <InputError
                                        class="mt-2"
                                        :message="
                                            errorFor(
                                                `references.${index}.phone`,
                                            )
                                        "
                                    />
                                </div>
                            </div>

                            <InputError
                                class="mt-3"
                                :message="
                                    errorFor(`references.${index}.contact`)
                                "
                            />
                        </div>

                        <InputError :message="errorFor('references')" />

                        <button
                            v-if="form.references.length < 5"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md border border-[#eceee6] px-3 py-2 text-xs font-bold text-[#0b2545] transition hover:border-[#7bc043] hover:bg-[#edf7e8]"
                            @click="addReference"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            Add another reference
                        </button>
                    </div>

                    <!-- STEP 5: REVIEW + DECLARATIONS + SIGNATURE -->
                    <div v-if="step === 4" class="mt-7 space-y-5">
                        <div class="rounded-xl border border-[#eceee6]">
                            <div
                                v-for="section in reviewSections"
                                :key="section.title"
                                class="border-b border-[#eceee6] p-5 last:border-b-0"
                            >
                                <div
                                    class="flex items-center justify-between gap-4"
                                >
                                    <p
                                        class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                                    >
                                        {{ section.title }}
                                    </p>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-[#4b6074] transition hover:text-[#0b2545]"
                                        @click="goTo(section.step)"
                                    >
                                        <Pencil class="h-3 w-3" />
                                        Edit
                                    </button>
                                </div>

                                <dl class="mt-3 space-y-2">
                                    <div
                                        v-for="[label, value] in section.rows"
                                        :key="label"
                                        class="grid gap-1 sm:grid-cols-[13rem_1fr] sm:gap-4"
                                    >
                                        <dt class="text-sm text-[#7d8a9a]">
                                            {{ label }}
                                        </dt>
                                        <dd
                                            class="text-sm font-bold break-words text-[#0b2545]"
                                        >
                                            {{ value }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <div
                            v-for="declaration in declarations"
                            :key="declaration.key"
                            class="rounded-xl border p-5 transition"
                            :class="
                                form[declaration.key]
                                    ? 'border-[#7bc043]/50 bg-[#edf7e8]/50'
                                    : 'border-[#eceee6]'
                            "
                        >
                            <label
                                class="flex cursor-pointer gap-4 rounded-lg has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#7bc043]/40"
                            >
                                <input
                                    v-model="form[declaration.key]"
                                    type="checkbox"
                                    class="sr-only"
                                />
                                <!-- Drawn rather than native: the browser's own
                                     checkbox renders as a heavy dark square here
                                     and reads as already-ticked. -->
                                <span
                                    aria-hidden="true"
                                    class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded border-2 transition"
                                    :class="
                                        form[declaration.key]
                                            ? 'border-[#7bc043] bg-[#7bc043] text-white'
                                            : 'border-[#c8d4c0] bg-white'
                                    "
                                >
                                    <Check
                                        v-if="form[declaration.key]"
                                        class="h-3.5 w-3.5"
                                    />
                                </span>
                                <span>
                                    <span
                                        class="block text-sm font-black text-[#0b2545]"
                                    >
                                        {{ declaration.title }}
                                    </span>
                                    <!-- Split on blank lines so a declaration
                                         written as several paragraphs reads as
                                         several paragraphs. -->
                                    <span
                                        v-for="(
                                            paragraph, index
                                        ) in declaration.body.split('\n\n')"
                                        :key="index"
                                        class="mt-2 block text-sm leading-6 text-[#4b6074]"
                                    >
                                        {{ paragraph }}
                                    </span>
                                </span>
                            </label>
                            <InputError
                                class="mt-2"
                                :message="errorFor(declaration.key)"
                            />
                        </div>

                        <div class="rounded-xl bg-[#0b2545] p-6 text-white">
                            <p
                                class="text-xs font-bold tracking-wider text-[#7bc043] uppercase"
                            >
                                Electronic signature
                            </p>
                            <p class="mt-3 text-sm leading-6 text-white/75">
                                By typing your complete legal name below and
                                submitting this application, you acknowledge
                                that you are voluntarily applying for
                                employment, that you have personally completed
                                or reviewed this application, that your
                                submission constitutes your electronic
                                signature, and that you have read and understood
                                every declaration above.
                            </p>
                            <label
                                for="signature_name"
                                class="mt-5 block text-xs font-bold tracking-wider text-white/60 uppercase"
                            >
                                Type your complete legal name
                            </label>
                            <input
                                id="signature_name"
                                v-model="form.signature_name"
                                type="text"
                                autocomplete="off"
                                class="mt-2 w-full rounded-lg border border-white/20 bg-white/10 px-4 py-3 text-lg font-bold text-white placeholder-white/40 transition focus:border-[#7bc043] focus:ring-2 focus:ring-[#7bc043]/40 focus:outline-none"
                                :placeholder="
                                    form.full_name || 'Your full legal name'
                                "
                            />
                            <InputError
                                class="mt-2"
                                :message="errorFor('signature_name')"
                            />
                        </div>
                    </div>

                    <!-- NAVIGATION -->
                    <div
                        class="mt-9 flex items-center justify-between gap-4 border-t border-[#eceee6] pt-6"
                    >
                        <button
                            v-if="step > 0"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-md border border-[#eceee6] px-5 py-3 text-sm font-bold text-[#0b2545] transition hover:bg-[#f5f7f9]"
                            @click="back"
                        >
                            <ArrowLeft class="h-4 w-4" />
                            Back
                        </button>
                        <span v-else></span>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group inline-flex items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <template v-if="isLastStep">
                                {{
                                    form.processing
                                        ? 'Submitting…'
                                        : 'Submit application'
                                }}
                            </template>
                            <template v-else>Continue</template>
                            <ArrowRight
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </button>
                    </div>
                </form>

                <p class="mt-4 text-center text-xs text-[#7d8a9a]">
                    Your answers are saved on this device as you go, so you can
                    finish later. Uploaded files are not saved and will need to
                    be attached again.
                </p>
            </div>

            <!-- CONFIRMATION -->
            <div
                v-if="justSubmitted"
                class="fixed inset-0 z-50 flex items-center-safe justify-center overflow-y-auto bg-[#0b2545]/70 px-5 py-10 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-labelledby="submitted-heading"
            >
                <!-- Deliberately not dismissible: there is nothing behind it
                     worth returning to, and the form it covers has been reset.
                     Both ways out lead somewhere useful. -->
                <div
                    class="w-full max-w-lg rounded-2xl bg-white p-8 text-center sm:p-10"
                >
                    <span
                        class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[#edf7e8]"
                    >
                        <CheckCircle2 class="h-9 w-9 text-[#7bc043]" />
                    </span>

                    <h2
                        id="submitted-heading"
                        class="mt-6 text-2xl font-black tracking-tight text-[#0b2545] md:text-3xl"
                    >
                        Application received
                    </h2>

                    <p class="mt-4 text-sm leading-7 text-[#4b6074]">
                        Thank you. Your Electronic Employment Application for
                        <span class="font-bold text-[#0b2545]">
                            {{ job.title }}
                        </span>
                        has been submitted, along with your documents and
                        references. Our recruitment team reviews every
                        application and will contact you through your preferred
                        method if there is a fit.
                    </p>

                    <button
                        type="button"
                        class="group mt-8 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#7bc043] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#69a935]"
                        @click="backToCareers"
                    >
                        Browse other roles
                        <ArrowRight
                            class="h-4 w-4 transition group-hover:translate-x-0.5"
                        />
                    </button>

                    <p class="mt-4 text-xs text-[#7d8a9a]">
                        Returning to careers in {{ secondsLeft }}
                        {{ secondsLeft === 1 ? 'second' : 'seconds' }}.
                    </p>
                </div>
            </div>
        </main>
    </MarketingLayout>
</template>
