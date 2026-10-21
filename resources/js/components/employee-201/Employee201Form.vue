<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FileDown } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import BirthdateInput from '@/components/BirthdateInput.vue';
import DocumentsSection from '@/components/employee-201/DocumentsSection.vue';
import FieldValue from '@/components/employee-201/FieldValue.vue';
import RepeatingSection from '@/components/employee-201/RepeatingSection.vue';
import type { ChecklistEntry } from '@/components/employee-201/RequiredDocuments.vue';
import SectionEditToggle from '@/components/employee-201/SectionEditToggle.vue';
import TrainingCertificates from '@/components/employee-201/TrainingCertificates.vue';
import type { TrainingCertificate } from '@/components/employee-201/TrainingCertificates.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';

type Option = { value: string; label: string };
type Row = Record<string, unknown> & { id: number };
type SimpleField = {
    key: string;
    label: string;
    type?: string;
    options?: Option[];
};

const sexOptions: Option[] = [
    { value: 'Male', label: 'Male' },
    { value: 'Female', label: 'Female' },
];

const civilStatusOptions: Option[] = [
    'Single',
    'Married',
    'Widowed',
    'Separated',
    'Annulled',
    'Other',
].map((v) => ({ value: v, label: v }));

type Endpoints = {
    pds: string;
    educations: string;
    workExperiences: string;
    trainings: string;
    eligibilities: string;
    voluntaryWorks: string;
    children: string;
    references: string;
    skills: string;
    documents: string;
};

type DocumentRow = {
    id: number;
    document_type_id: number;
    type_name: string;
    title: string | null;
    original_name: string;
    size: number;
    uploaded_at: string | null;
    download_url: string;
    preview_url: string;
    preview_kind: string;
    delete_url: string;
    update_url: string | null;
};

const props = defineProps<{
    canEdit: boolean;
    pds: Record<string, any>;
    educations: Row[];
    workExperiences: Row[];
    trainings: Row[];
    eligibilities: Row[];
    voluntaryWorks: Row[];
    children: Row[];
    references: Row[];
    skills: Row[];
    documents: DocumentRow[];
    checklist: ChecklistEntry[];
    options: {
        educationLevels: Option[];
        appointmentStatuses: Option[];
        ldTypes: Option[];
        documentTypes: Option[];
    };
    endpoints: Endpoints;
    /** When provided, a Download 201 PDF button shows beside the nav title. */
    pdfUrl?: string;
}>();

const form = useForm<Record<string, any>>({ ...props.pds });

const editingSection = ref<string | null>(null);

function startEditing(section: string): void {
    form.clearErrors();
    editingSection.value = section;
}

function savePersonal(): void {
    form.put(props.endpoints.pds, {
        preserveScroll: true,
        onSuccess: () => {
            editingSection.value = null;
        },
    });
}

function cancelEditing(): void {
    form.reset();
    form.clearErrors();
    editingSection.value = null;
}

const personalFields: SimpleField[] = [
    { key: 'surname', label: 'Surname' },
    { key: 'first_name', label: 'First Name' },
    { key: 'middle_name', label: 'Middle Name' },
    { key: 'name_extension', label: 'Ext. (Jr./Sr.)' },
    { key: 'date_of_birth', label: 'Date of Birth', type: 'birthdate' },
    { key: 'place_of_birth', label: 'Place of Birth' },
    { key: 'sex', label: 'Sex', type: 'select', options: sexOptions },
    {
        key: 'civil_status',
        label: 'Civil Status',
        type: 'select',
        options: civilStatusOptions,
    },
    { key: 'religion', label: 'Religion' },
    { key: 'blood_type', label: 'Blood Type' },
    { key: 'height_m', label: 'Height (m)', type: 'number' },
    { key: 'weight_kg', label: 'Weight (kg)', type: 'number' },
    { key: 'citizenship', label: 'Citizenship' },
];

const contactFields: SimpleField[] = [
    { key: 'telephone', label: 'Telephone' },
    { key: 'mobile', label: 'Mobile' },
    { key: 'personal_email', label: 'Personal Email', type: 'email' },
];

const governmentIdFields: SimpleField[] = [
    { key: 'sss_number', label: 'SSS Number' },
    { key: 'philhealth_number', label: 'PhilHealth Number' },
    { key: 'pagibig_number', label: 'Pag-IBIG Number' },
    { key: 'tin', label: 'TIN' },
    { key: 'agency_employee_number', label: 'Agency Employee Number' },
];

const emergencyFields: SimpleField[] = [
    { key: 'emergency_contact_name', label: 'Contact Name' },
    { key: 'emergency_contact_phone', label: 'Contact Phone' },
    { key: 'emergency_contact_relationship', label: 'Relationship' },
];

const residentialFields: SimpleField[] = [
    { key: 'res_house_lot', label: 'House / Block / Lot No.' },
    { key: 'res_street', label: 'Street' },
    { key: 'res_subdivision', label: 'Subdivision / Village' },
    { key: 'res_barangay', label: 'Barangay' },
    { key: 'res_city', label: 'City / Municipality' },
    { key: 'res_province', label: 'Province' },
    { key: 'res_zip', label: 'ZIP Code' },
];

const permanentFields: SimpleField[] = [
    { key: 'perm_house_lot', label: 'House / Block / Lot No.' },
    { key: 'perm_street', label: 'Street' },
    { key: 'perm_subdivision', label: 'Subdivision / Village' },
    { key: 'perm_barangay', label: 'Barangay' },
    { key: 'perm_city', label: 'City / Municipality' },
    { key: 'perm_province', label: 'Province' },
    { key: 'perm_zip', label: 'ZIP Code' },
];

const spouseFields: SimpleField[] = [
    { key: 'spouse_surname', label: 'Surname' },
    { key: 'spouse_first_name', label: 'First Name' },
    { key: 'spouse_middle_name', label: 'Middle Name' },
    { key: 'spouse_name_extension', label: 'Ext.' },
    { key: 'spouse_occupation', label: 'Occupation' },
    { key: 'spouse_employer', label: 'Employer / Business' },
    { key: 'spouse_business_address', label: 'Business Address' },
    { key: 'spouse_telephone', label: 'Telephone' },
];

const fatherFields: SimpleField[] = [
    { key: 'father_surname', label: 'Surname' },
    { key: 'father_first_name', label: 'First Name' },
    { key: 'father_middle_name', label: 'Middle Name' },
    { key: 'father_name_extension', label: 'Ext.' },
];

const motherFields: SimpleField[] = [
    { key: 'mother_surname', label: 'Surname' },
    { key: 'mother_first_name', label: 'First Name' },
    { key: 'mother_middle_name', label: 'Middle Name' },
];

const declarations: { key: string; detail: string; label: string }[] = [
    {
        key: 'related_to_appointing_authority',
        detail: 'related_to_appointing_authority_details',
        label: 'Are you related within the third degree to the appointing authority?',
    },
    {
        key: 'guilty_admin_offense',
        detail: 'guilty_admin_offense_details',
        label: 'Have you been found guilty of any administrative offense?',
    },
    {
        key: 'criminally_charged',
        detail: 'criminally_charged_details',
        label: 'Have you been criminally charged before any court?',
    },
    {
        key: 'convicted',
        detail: 'convicted_details',
        label: 'Have you been convicted of any crime or violation of any law?',
    },
    {
        key: 'separated_from_service',
        detail: 'separated_from_service_details',
        label: 'Have you been separated from the service (resignation, retirement, dismissal, etc.)?',
    },
    {
        key: 'candidate_resigned',
        detail: 'candidate_resigned_details',
        label: 'Have you been a candidate in a national/local election, or resigned to campaign?',
    },
    {
        key: 'immigrant_or_resident_abroad',
        detail: 'immigrant_or_resident_abroad_details',
        label: 'Have you acquired the status of an immigrant or permanent resident of another country?',
    },
    {
        key: 'is_indigenous',
        detail: 'is_indigenous_details',
        label: 'Are you a member of any indigenous group?',
    },
    {
        key: 'is_pwd',
        detail: 'is_pwd_details',
        label: 'Are you a person with disability?',
    },
    {
        key: 'is_solo_parent',
        detail: 'is_solo_parent_details',
        label: 'Are you a solo parent?',
    },
];

const educationFields = [
    {
        key: 'level',
        label: 'Level',
        type: 'select',
        options: props.options.educationLevels,
        span: true,
    },
    { key: 'school_name', label: 'Name of School', span: true },
    { key: 'degree_course', label: 'Degree / Course', span: true },
    { key: 'period_from', label: 'From (year)', type: 'number' },
    { key: 'period_to', label: 'To (year)', type: 'number' },
    { key: 'highest_level_units', label: 'Highest Level / Units Earned' },
    { key: 'year_graduated', label: 'Year Graduated' },
    { key: 'honors', label: 'Scholarship / Honors', span: true },
] as const;

const workFields = [
    { key: 'position_title', label: 'Position Title', span: true },
    { key: 'organization', label: 'Company / Agency', span: true },
    { key: 'date_from', label: 'From (month & year)', type: 'month' },
    { key: 'date_to', label: 'To (month & year)', type: 'month' },
    {
        key: 'is_current',
        label: 'Currently employed here',
        type: 'checkbox',
        span: true,
    },
    {
        key: 'appointment_status',
        label: 'Status of Appointment',
        type: 'select',
        options: props.options.appointmentStatuses,
    },
] as const;

const trainingFields = [
    { key: 'title', label: 'Title of Training', span: true },
    { key: 'date_from', label: 'From (month & year)', type: 'month' },
    { key: 'date_to', label: 'To (month & year)', type: 'month' },
    { key: 'hours', label: 'Number of Hours', type: 'number' },
    {
        key: 'ld_type',
        label: 'Type of L&D',
        type: 'select',
        options: props.options.ldTypes,
    },
    { key: 'conducted_by', label: 'Conducted / Sponsored By', span: true },
] as const;

const eligibilityFields = [
    { key: 'title', label: 'Eligibility', span: true },
    { key: 'rating', label: 'Rating' },
    { key: 'exam_date', label: 'Date of Examination', type: 'date' },
    { key: 'exam_place', label: 'Place of Examination', span: true },
    { key: 'license_number', label: 'License Number' },
    { key: 'validity_date', label: 'Date of Validity', type: 'date' },
] as const;

const voluntaryFields = [
    {
        key: 'organization_name_address',
        label: 'Organization (Name & Address)',
        span: true,
    },
    { key: 'date_from', label: 'From (month & year)', type: 'month' },
    { key: 'date_to', label: 'To (month & year)', type: 'month' },
    { key: 'hours', label: 'Number of Hours', type: 'number' },
    { key: 'position_nature', label: 'Position / Nature of Work', span: true },
] as const;

const childrenFields = [
    { key: 'name', label: 'Name of Child', span: true },
    {
        key: 'date_of_birth',
        label: 'Date of Birth',
        type: 'birthdate',
        span: true,
    },
] as const;

const referenceFields = [
    { key: 'name', label: 'Name', span: true },
    { key: 'address', label: 'Address', span: true },
    { key: 'telephone', label: 'Telephone' },
] as const;

const skillFields = [
    {
        key: 'value',
        label: 'Skill / Hobby / Recognition / Membership',
        span: true,
    },
] as const;

// Side-nav sections (anchors) for the sticky navigator.
const sections = [
    { id: 'personal', label: 'Personal' },
    { id: 'contact', label: 'Contact' },
    { id: 'government-ids', label: 'Government IDs' },
    { id: 'emergency', label: 'Emergency Contact' },
    { id: 'address', label: 'Address' },
    { id: 'family', label: 'Family Background' },
    { id: 'declarations', label: 'Declarations' },
    { id: 'education', label: 'Education' },
    { id: 'work', label: 'Work Experience' },
    { id: 'eligibility', label: 'Eligibility' },
    { id: 'training', label: 'Learning & Development' },
    { id: 'voluntary', label: 'Voluntary Work' },
    { id: 'children', label: 'Children' },
    { id: 'references', label: 'References' },
    { id: 'skills', label: 'Special Skills' },
    { id: 'documents', label: 'Documents' },
] as const;

const activeSection = ref<string>(sections[0].id);

function scrollToSection(id: string): void {
    activeSection.value = id;
    document
        .getElementById(id)
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

let observer: IntersectionObserver | null = null;

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    activeSection.value = entry.target.id;
                }
            }
        },
        { rootMargin: '-10% 0px -80% 0px', threshold: 0 },
    );

    for (const section of sections) {
        const element = document.getElementById(section.id);

        if (element) {
            observer.observe(element);
        }
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
    observer = null;
});
</script>

<template>
    <div class="flex flex-col gap-6">
        <!--
            320px, matching the job description editor: the two tabs sit behind
            the same tab strip, and a nav that changes width between them reads
            as the page jumping.
        -->
        <div
            class="lg:grid lg:grid-cols-[320px_minmax(0,1fr)] lg:items-start lg:gap-8"
        >
            <!-- Section navigator -->
            <nav
                class="sticky top-4 z-10 mb-4 max-h-[calc(100vh-2rem)] overflow-y-auto lg:mb-0"
            >
                <div class="mb-2 flex items-center gap-1.5 px-3">
                    <TooltipProvider v-if="pdfUrl" :delay-duration="200">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    as-child
                                    variant="link"
                                    size="icon"
                                    class="size-6"
                                >
                                    <a
                                        :href="pdfUrl"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <FileDown class="size-4" />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent
                                >Download Information Sheet</TooltipContent
                            >
                        </Tooltip>
                    </TooltipProvider>
                    <p
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        Information Sheet
                    </p>
                </div>
                <ul class="hidden flex-col gap-0.5 lg:flex">
                    <li v-for="section in sections" :key="section.id">
                        <button
                            type="button"
                            :class="[
                                'w-full cursor-pointer rounded-md px-3 py-1.5 text-left text-sm transition',
                                activeSection === section.id
                                    ? 'bg-muted font-medium text-foreground'
                                    : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                            ]"
                            @click="scrollToSection(section.id)"
                        >
                            {{ section.label }}
                        </button>
                    </li>
                </ul>
            </nav>

            <div class="flex min-w-0 flex-col gap-6">
                <form
                    class="flex flex-col gap-6"
                    @submit.prevent="savePersonal"
                >
                    <section
                        id="personal"
                        class="scroll-mt-4 rounded-xl border bg-card p-4"
                    >
                        <div
                            class="mb-4 flex items-center justify-between gap-2"
                        >
                            <h3 class="font-semibold">Personal Information</h3>
                            <SectionEditToggle
                                :active="editingSection === 'personal'"
                                :can-edit="canEdit"
                                :processing="form.processing"
                                @edit="startEditing('personal')"
                                @save="savePersonal"
                                @cancel="cancelEditing"
                            />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="field in personalFields"
                                :key="field.key"
                                class="grid gap-1.5"
                            >
                                <Label :for="field.key">{{
                                    field.label
                                }}</Label>
                                <FieldValue
                                    v-if="editingSection !== 'personal'"
                                    :value="form[field.key]"
                                    :type="field.type"
                                    :options="field.options"
                                />
                                <BirthdateInput
                                    v-else-if="field.type === 'birthdate'"
                                    :id="field.key"
                                    v-model="form[field.key]"
                                />
                                <Select
                                    v-else-if="field.type === 'select'"
                                    v-model="form[field.key]"
                                >
                                    <SelectTrigger :id="field.key"
                                        ><SelectValue placeholder="Select…"
                                    /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="o in field.options"
                                            :key="o.value"
                                            :value="o.value"
                                            >{{ o.label }}</SelectItem
                                        >
                                    </SelectContent>
                                </Select>
                                <Input
                                    v-else
                                    :id="field.key"
                                    v-model="form[field.key]"
                                    :type="field.type ?? 'text'"
                                    :step="
                                        field.type === 'number'
                                            ? 'any'
                                            : undefined
                                    "
                                />
                                <InputError :message="form.errors[field.key]" />
                            </div>
                        </div>
                    </section>

                    <section
                        id="contact"
                        class="scroll-mt-4 rounded-xl border bg-card p-4"
                    >
                        <div
                            class="mb-4 flex items-center justify-between gap-2"
                        >
                            <h3 class="font-semibold">Contact Information</h3>
                            <SectionEditToggle
                                :active="editingSection === 'contact'"
                                :can-edit="canEdit"
                                :processing="form.processing"
                                @edit="startEditing('contact')"
                                @save="savePersonal"
                                @cancel="cancelEditing"
                            />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div
                                v-for="field in contactFields"
                                :key="field.key"
                                class="grid gap-1.5"
                            >
                                <Label :for="field.key">{{
                                    field.label
                                }}</Label>
                                <FieldValue
                                    v-if="editingSection !== 'contact'"
                                    :value="form[field.key]"
                                    :type="field.type"
                                />
                                <Input
                                    v-else
                                    :id="field.key"
                                    v-model="form[field.key]"
                                    :type="field.type ?? 'text'"
                                />
                                <InputError :message="form.errors[field.key]" />
                            </div>
                        </div>
                    </section>

                    <div class="grid gap-6 lg:grid-cols-2">
                        <section
                            id="government-ids"
                            class="scroll-mt-4 rounded-xl border bg-card p-4"
                        >
                            <div
                                class="mb-4 flex items-center justify-between gap-2"
                            >
                                <h3 class="font-semibold">Government IDs</h3>
                                <SectionEditToggle
                                    :active="
                                        editingSection === 'government-ids'
                                    "
                                    :can-edit="canEdit"
                                    :processing="form.processing"
                                    @edit="startEditing('government-ids')"
                                    @save="savePersonal"
                                    @cancel="cancelEditing"
                                />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div
                                    v-for="field in governmentIdFields"
                                    :key="field.key"
                                    class="grid gap-1.5"
                                >
                                    <Label :for="field.key">{{
                                        field.label
                                    }}</Label>
                                    <FieldValue
                                        v-if="
                                            editingSection !== 'government-ids'
                                        "
                                        :value="form[field.key]"
                                    />
                                    <Input
                                        v-else
                                        :id="field.key"
                                        v-model="form[field.key]"
                                    />
                                    <InputError
                                        :message="form.errors[field.key]"
                                    />
                                </div>
                            </div>
                        </section>

                        <section
                            id="emergency"
                            class="scroll-mt-4 rounded-xl border bg-card p-4"
                        >
                            <div
                                class="mb-4 flex items-center justify-between gap-2"
                            >
                                <h3 class="font-semibold">Emergency Contact</h3>
                                <SectionEditToggle
                                    :active="editingSection === 'emergency'"
                                    :can-edit="canEdit"
                                    :processing="form.processing"
                                    @edit="startEditing('emergency')"
                                    @save="savePersonal"
                                    @cancel="cancelEditing"
                                />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div
                                    v-for="field in emergencyFields"
                                    :key="field.key"
                                    class="grid gap-1.5"
                                >
                                    <Label :for="field.key">{{
                                        field.label
                                    }}</Label>
                                    <FieldValue
                                        v-if="editingSection !== 'emergency'"
                                        :value="form[field.key]"
                                    />
                                    <Input
                                        v-else
                                        :id="field.key"
                                        v-model="form[field.key]"
                                    />
                                    <InputError
                                        :message="form.errors[field.key]"
                                    />
                                </div>
                            </div>
                        </section>
                    </div>

                    <div
                        id="address"
                        class="grid scroll-mt-4 gap-6 lg:grid-cols-2"
                    >
                        <section class="rounded-xl border bg-card p-4">
                            <div
                                class="mb-4 flex items-center justify-between gap-2"
                            >
                                <h3 class="font-semibold">
                                    Residential Address
                                </h3>
                                <SectionEditToggle
                                    :active="editingSection === 'residential'"
                                    :can-edit="canEdit"
                                    :processing="form.processing"
                                    @edit="startEditing('residential')"
                                    @save="savePersonal"
                                    @cancel="cancelEditing"
                                />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div
                                    v-for="field in residentialFields"
                                    :key="field.key"
                                    class="grid gap-1.5"
                                >
                                    <Label :for="field.key">{{
                                        field.label
                                    }}</Label>
                                    <FieldValue
                                        v-if="editingSection !== 'residential'"
                                        :value="form[field.key]"
                                    />
                                    <Input
                                        v-else
                                        :id="field.key"
                                        v-model="form[field.key]"
                                    />
                                    <InputError
                                        :message="form.errors[field.key]"
                                    />
                                </div>
                            </div>
                        </section>

                        <section class="rounded-xl border bg-card p-4">
                            <div
                                class="mb-4 flex items-center justify-between gap-2"
                            >
                                <h3 class="font-semibold">Permanent Address</h3>
                                <div class="flex items-center gap-2">
                                    <label
                                        class="flex items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            v-model="
                                                form.perm_same_as_residential
                                            "
                                            :disabled="
                                                editingSection !== 'permanent'
                                            "
                                        />
                                        Same as residential
                                    </label>
                                    <SectionEditToggle
                                        :active="editingSection === 'permanent'"
                                        :can-edit="canEdit"
                                        :processing="form.processing"
                                        @edit="startEditing('permanent')"
                                        @save="savePersonal"
                                        @cancel="cancelEditing"
                                    />
                                </div>
                            </div>
                            <div
                                v-if="!form.perm_same_as_residential"
                                class="grid gap-4 sm:grid-cols-2"
                            >
                                <div
                                    v-for="field in permanentFields"
                                    :key="field.key"
                                    class="grid gap-1.5"
                                >
                                    <Label :for="field.key">{{
                                        field.label
                                    }}</Label>
                                    <FieldValue
                                        v-if="editingSection !== 'permanent'"
                                        :value="form[field.key]"
                                    />
                                    <Input
                                        v-else
                                        :id="field.key"
                                        v-model="form[field.key]"
                                    />
                                    <InputError
                                        :message="form.errors[field.key]"
                                    />
                                </div>
                            </div>
                            <p v-else class="text-sm text-muted-foreground">
                                Using the residential address above.
                            </p>
                        </section>
                    </div>

                    <section
                        id="family"
                        class="scroll-mt-4 rounded-xl border bg-card p-4"
                    >
                        <div
                            class="mb-4 flex items-center justify-between gap-2"
                        >
                            <h3 class="font-semibold">Family Background</h3>
                            <SectionEditToggle
                                :active="editingSection === 'family'"
                                :can-edit="canEdit"
                                :processing="form.processing"
                                @edit="startEditing('family')"
                                @save="savePersonal"
                                @cancel="cancelEditing"
                            />
                        </div>
                        <p
                            class="mb-2 text-sm font-medium text-muted-foreground"
                        >
                            Spouse
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div
                                v-for="field in spouseFields"
                                :key="field.key"
                                class="grid gap-1.5"
                            >
                                <Label :for="field.key">{{
                                    field.label
                                }}</Label>
                                <FieldValue
                                    v-if="editingSection !== 'family'"
                                    :value="form[field.key]"
                                />
                                <Input
                                    v-else
                                    :id="field.key"
                                    v-model="form[field.key]"
                                />
                                <InputError :message="form.errors[field.key]" />
                            </div>
                        </div>
                        <p
                            class="mt-6 mb-2 text-sm font-medium text-muted-foreground"
                        >
                            Father
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div
                                v-for="field in fatherFields"
                                :key="field.key"
                                class="grid gap-1.5"
                            >
                                <Label :for="field.key">{{
                                    field.label
                                }}</Label>
                                <FieldValue
                                    v-if="editingSection !== 'family'"
                                    :value="form[field.key]"
                                />
                                <Input
                                    v-else
                                    :id="field.key"
                                    v-model="form[field.key]"
                                />
                                <InputError :message="form.errors[field.key]" />
                            </div>
                        </div>
                        <p
                            class="mt-6 mb-2 text-sm font-medium text-muted-foreground"
                        >
                            Mother (maiden name)
                        </p>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div
                                v-for="field in motherFields"
                                :key="field.key"
                                class="grid gap-1.5"
                            >
                                <Label :for="field.key">{{
                                    field.label
                                }}</Label>
                                <FieldValue
                                    v-if="editingSection !== 'family'"
                                    :value="form[field.key]"
                                />
                                <Input
                                    v-else
                                    :id="field.key"
                                    v-model="form[field.key]"
                                />
                                <InputError :message="form.errors[field.key]" />
                            </div>
                        </div>
                    </section>

                    <section
                        id="declarations"
                        class="scroll-mt-4 rounded-xl border bg-card p-4"
                    >
                        <div
                            class="mb-4 flex items-center justify-between gap-2"
                        >
                            <h3 class="font-semibold">Declarations</h3>
                            <SectionEditToggle
                                :active="editingSection === 'declarations'"
                                :can-edit="canEdit"
                                :processing="form.processing"
                                @edit="startEditing('declarations')"
                                @save="savePersonal"
                                @cancel="cancelEditing"
                            />
                        </div>
                        <div class="flex flex-col gap-4">
                            <div
                                v-for="item in declarations"
                                :key="item.key"
                                class="rounded-lg border p-3"
                            >
                                <label class="flex items-start gap-3 text-sm">
                                    <Checkbox
                                        v-model="form[item.key]"
                                        :disabled="
                                            editingSection !== 'declarations'
                                        "
                                        class="mt-0.5"
                                    />
                                    <span>{{ item.label }}</span>
                                </label>
                                <div v-if="form[item.key]" class="mt-2 pl-7">
                                    <Label :for="item.detail" class="text-xs"
                                        >If yes, give details</Label
                                    >
                                    <FieldValue
                                        v-if="editingSection !== 'declarations'"
                                        :value="form[item.detail]"
                                    />
                                    <textarea
                                        v-else
                                        :id="item.detail"
                                        v-model="form[item.detail]"
                                        rows="2"
                                        class="mt-1 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                    <InputError
                                        :message="form.errors[item.detail]"
                                    />
                                </div>
                            </div>
                        </div>
                    </section>
                </form>

                <div id="education" class="scroll-mt-4">
                    <RepeatingSection
                        title="Educational Background"
                        :rows="educations"
                        :fields="educationFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.educations"
                    />
                </div>
                <div id="work" class="scroll-mt-4">
                    <RepeatingSection
                        title="Work Experience"
                        :rows="workExperiences"
                        :fields="workFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.workExperiences"
                    />
                </div>
                <div id="eligibility" class="scroll-mt-4">
                    <RepeatingSection
                        title="Civil Service Eligibility"
                        :rows="eligibilities"
                        :fields="eligibilityFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.eligibilities"
                    />
                </div>
                <div id="training" class="scroll-mt-4">
                    <RepeatingSection
                        title="Learning & Development (Trainings)"
                        :rows="trainings"
                        :fields="trainingFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.trainings"
                    >
                        <template #row="{ row }">
                            <TrainingCertificates
                                :certificates="
                                    row.certificates as TrainingCertificate[]
                                "
                                :store-url="row.certificates_url as string"
                                :can-edit="canEdit"
                            />
                        </template>
                    </RepeatingSection>
                </div>
                <div id="voluntary" class="scroll-mt-4">
                    <RepeatingSection
                        title="Voluntary Work"
                        :rows="voluntaryWorks"
                        :fields="voluntaryFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.voluntaryWorks"
                    />
                </div>
                <div id="children" class="scroll-mt-4">
                    <RepeatingSection
                        title="Children"
                        :rows="children"
                        :fields="childrenFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.children"
                    />
                </div>
                <div id="references" class="scroll-mt-4">
                    <RepeatingSection
                        title="Character References"
                        :rows="references"
                        :fields="referenceFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.references"
                    />
                </div>
                <div id="skills" class="scroll-mt-4">
                    <RepeatingSection
                        title="Special Skills, Hobbies, Recognitions & Memberships"
                        :rows="skills"
                        :fields="skillFields as unknown as any[]"
                        :can-edit="canEdit"
                        :base-url="endpoints.skills"
                    />
                </div>
                <div id="documents" class="scroll-mt-4">
                    <DocumentsSection
                        :documents="documents"
                        :checklist="checklist"
                        :types="options.documentTypes"
                        :can-edit="canEdit"
                        :store-url="endpoints.documents"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
