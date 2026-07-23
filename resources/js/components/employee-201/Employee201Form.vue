<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Pencil, Save, X } from 'lucide-vue-next';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import RepeatingSection from '@/components/employee-201/RepeatingSection.vue';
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
    options: {
        educationLevels: Option[];
        appointmentStatuses: Option[];
        ldTypes: Option[];
    };
    endpoints: Endpoints;
}>();

const form = useForm<Record<string, any>>({ ...props.pds });

const editing = ref(false);

function savePersonal(): void {
    form.put(props.endpoints.pds, {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
        },
    });
}

function cancelEditing(): void {
    form.reset();
    form.clearErrors();
    editing.value = false;
}

const personalFields: SimpleField[] = [
    { key: 'surname', label: 'Surname' },
    { key: 'first_name', label: 'First Name' },
    { key: 'middle_name', label: 'Middle Name' },
    { key: 'name_extension', label: 'Ext. (Jr./Sr.)' },
    { key: 'date_of_birth', label: 'Date of Birth', type: 'date' },
    { key: 'place_of_birth', label: 'Place of Birth' },
    { key: 'sex', label: 'Sex', type: 'select', options: sexOptions },
    { key: 'civil_status', label: 'Civil Status', type: 'select', options: civilStatusOptions },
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
    { key: 'gsis_number', label: 'GSIS Number' },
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
    { key: 'related_to_appointing_authority', detail: 'related_to_appointing_authority_details', label: 'Are you related within the third degree to the appointing authority?' },
    { key: 'guilty_admin_offense', detail: 'guilty_admin_offense_details', label: 'Have you been found guilty of any administrative offense?' },
    { key: 'criminally_charged', detail: 'criminally_charged_details', label: 'Have you been criminally charged before any court?' },
    { key: 'convicted', detail: 'convicted_details', label: 'Have you been convicted of any crime or violation of any law?' },
    { key: 'separated_from_service', detail: 'separated_from_service_details', label: 'Have you been separated from the service (resignation, retirement, dismissal, etc.)?' },
    { key: 'candidate_resigned', detail: 'candidate_resigned_details', label: 'Have you been a candidate in a national/local election, or resigned to campaign?' },
    { key: 'immigrant_or_resident_abroad', detail: 'immigrant_or_resident_abroad_details', label: 'Have you acquired the status of an immigrant or permanent resident of another country?' },
    { key: 'is_indigenous', detail: 'is_indigenous_details', label: 'Are you a member of any indigenous group?' },
    { key: 'is_pwd', detail: 'is_pwd_details', label: 'Are you a person with disability?' },
    { key: 'is_solo_parent', detail: 'is_solo_parent_details', label: 'Are you a solo parent?' },
];

const educationFields = [
    { key: 'level', label: 'Level', type: 'select', options: props.options.educationLevels, span: true },
    { key: 'school_name', label: 'Name of School', span: true },
    { key: 'degree_course', label: 'Degree / Course', span: true },
    { key: 'period_from', label: 'From', type: 'date' },
    { key: 'period_to', label: 'To', type: 'date' },
    { key: 'highest_level_units', label: 'Highest Level / Units Earned' },
    { key: 'year_graduated', label: 'Year Graduated' },
    { key: 'honors', label: 'Scholarship / Honors', span: true },
] as const;

const workFields = [
    { key: 'position_title', label: 'Position Title', span: true },
    { key: 'organization', label: 'Company / Agency', span: true },
    { key: 'date_from', label: 'From', type: 'date' },
    { key: 'date_to', label: 'To', type: 'date' },
    { key: 'is_current', label: 'Currently employed here', type: 'checkbox', span: true },
    { key: 'monthly_salary', label: 'Monthly Salary', type: 'number' },
    { key: 'salary_grade_step', label: 'Salary Grade / Step' },
    { key: 'appointment_status', label: 'Status of Appointment', type: 'select', options: props.options.appointmentStatuses },
    { key: 'is_government_service', label: "Gov't service", type: 'checkbox' },
] as const;

const trainingFields = [
    { key: 'title', label: 'Title of Training', span: true },
    { key: 'date_from', label: 'From', type: 'date' },
    { key: 'date_to', label: 'To', type: 'date' },
    { key: 'hours', label: 'Number of Hours', type: 'number' },
    { key: 'ld_type', label: 'Type of L&D', type: 'select', options: props.options.ldTypes },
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
    { key: 'organization_name_address', label: 'Organization (Name & Address)', span: true },
    { key: 'date_from', label: 'From', type: 'date' },
    { key: 'date_to', label: 'To', type: 'date' },
    { key: 'hours', label: 'Number of Hours', type: 'number' },
    { key: 'position_nature', label: 'Position / Nature of Work', span: true },
] as const;

const childrenFields = [
    { key: 'name', label: 'Name of Child', span: true },
    { key: 'date_of_birth', label: 'Date of Birth', type: 'date' },
] as const;

const referenceFields = [
    { key: 'name', label: 'Name', span: true },
    { key: 'address', label: 'Address', span: true },
    { key: 'telephone', label: 'Telephone' },
] as const;

const skillFields = [
    { key: 'value', label: 'Skill / Hobby / Recognition / Membership', span: true },
] as const;
</script>

<template>
    <div class="flex flex-col gap-6">
        <div
            v-if="canEdit"
            class="flex items-center justify-between gap-2 rounded-xl border bg-card px-4 py-3"
        >
            <p class="text-sm text-muted-foreground">
                {{
                    editing
                        ? 'Editing — make your changes and save.'
                        : 'View only. Click Edit to make changes.'
                }}
            </p>
            <div class="flex gap-2">
                <template v-if="editing">
                    <Button
                        type="button"
                        variant="outline"
                        @click="cancelEditing"
                    >
                        <X class="mr-1 size-4" /> Cancel
                    </Button>
                    <Button
                        type="button"
                        :disabled="form.processing"
                        @click="savePersonal"
                    >
                        <Save class="mr-1 size-4" />
                        {{ form.processing ? 'Saving…' : 'Save' }}
                    </Button>
                </template>
                <Button v-else type="button" @click="editing = true">
                    <Pencil class="mr-1 size-4" /> Edit
                </Button>
            </div>
        </div>

        <form class="flex flex-col gap-6" @submit.prevent="savePersonal">
            <section class="rounded-xl border bg-card p-4">
                <h3 class="mb-4 font-semibold">Personal Information</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="field in personalFields" :key="field.key" class="grid gap-1.5">
                        <Label :for="field.key">{{ field.label }}</Label>
                        <Select v-if="field.type === 'select'" v-model="form[field.key]" :disabled="!editing">
                            <SelectTrigger :id="field.key"><SelectValue placeholder="Select…" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="o in field.options" :key="o.value" :value="o.value">{{ o.label }}</SelectItem>
                            </SelectContent>
                        </Select>
                        <Input v-else :id="field.key" v-model="form[field.key]" :type="field.type ?? 'text'" :step="field.type === 'number' ? 'any' : undefined" :disabled="!editing" />
                        <InputError :message="form.errors[field.key]" />
                    </div>
                </div>
            </section>

            <section class="rounded-xl border bg-card p-4">
                <h3 class="mb-4 font-semibold">Contact Information</h3>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div v-for="field in contactFields" :key="field.key" class="grid gap-1.5">
                        <Label :for="field.key">{{ field.label }}</Label>
                        <Input :id="field.key" v-model="form[field.key]" :type="field.type ?? 'text'" :disabled="!editing" />
                        <InputError :message="form.errors[field.key]" />
                    </div>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-xl border bg-card p-4">
                    <h3 class="mb-4 font-semibold">Government IDs</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="field in governmentIdFields" :key="field.key" class="grid gap-1.5">
                            <Label :for="field.key">{{ field.label }}</Label>
                            <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                            <InputError :message="form.errors[field.key]" />
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border bg-card p-4">
                    <h3 class="mb-4 font-semibold">Emergency Contact</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="field in emergencyFields" :key="field.key" class="grid gap-1.5">
                            <Label :for="field.key">{{ field.label }}</Label>
                            <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                            <InputError :message="form.errors[field.key]" />
                        </div>
                    </div>
                </section>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-xl border bg-card p-4">
                    <h3 class="mb-4 font-semibold">Residential Address</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="field in residentialFields" :key="field.key" class="grid gap-1.5">
                            <Label :for="field.key">{{ field.label }}</Label>
                            <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                            <InputError :message="form.errors[field.key]" />
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border bg-card p-4">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h3 class="font-semibold">Permanent Address</h3>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox v-model="form.perm_same_as_residential" :disabled="!editing" />
                            Same as residential
                        </label>
                    </div>
                    <div v-if="!form.perm_same_as_residential" class="grid gap-4 sm:grid-cols-2">
                        <div v-for="field in permanentFields" :key="field.key" class="grid gap-1.5">
                            <Label :for="field.key">{{ field.label }}</Label>
                            <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                            <InputError :message="form.errors[field.key]" />
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">Using the residential address above.</p>
                </section>
            </div>

            <section class="rounded-xl border bg-card p-4">
                <h3 class="mb-4 font-semibold">Family Background</h3>
                <p class="mb-2 text-sm font-medium text-muted-foreground">Spouse</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="field in spouseFields" :key="field.key" class="grid gap-1.5">
                        <Label :for="field.key">{{ field.label }}</Label>
                        <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                        <InputError :message="form.errors[field.key]" />
                    </div>
                </div>
                <p class="mb-2 mt-6 text-sm font-medium text-muted-foreground">Father</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="field in fatherFields" :key="field.key" class="grid gap-1.5">
                        <Label :for="field.key">{{ field.label }}</Label>
                        <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                        <InputError :message="form.errors[field.key]" />
                    </div>
                </div>
                <p class="mb-2 mt-6 text-sm font-medium text-muted-foreground">Mother (maiden name)</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="field in motherFields" :key="field.key" class="grid gap-1.5">
                        <Label :for="field.key">{{ field.label }}</Label>
                        <Input :id="field.key" v-model="form[field.key]" :disabled="!editing" />
                        <InputError :message="form.errors[field.key]" />
                    </div>
                </div>
            </section>

            <section class="rounded-xl border bg-card p-4">
                <h3 class="mb-4 font-semibold">Declarations</h3>
                <div class="flex flex-col gap-4">
                    <div v-for="item in declarations" :key="item.key" class="rounded-lg border p-3">
                        <label class="flex items-start gap-3 text-sm">
                            <Checkbox v-model="form[item.key]" :disabled="!editing" class="mt-0.5" />
                            <span>{{ item.label }}</span>
                        </label>
                        <div v-if="form[item.key]" class="mt-2 pl-7">
                            <Label :for="item.detail" class="text-xs">If yes, give details</Label>
                            <textarea :id="item.detail" v-model="form[item.detail]" :disabled="!editing" rows="2" class="mt-1 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50" />
                            <InputError :message="form.errors[item.detail]" />
                        </div>
                    </div>
                </div>
            </section>

            <div v-if="editing" class="sticky bottom-4 flex justify-end">
                <Button type="submit" :disabled="form.processing" class="shadow-lg">
                    <Save class="mr-1 size-4" />
                    {{ form.processing ? 'Saving…' : 'Save Personal Details' }}
                </Button>
            </div>
        </form>

        <RepeatingSection title="Educational Background" :rows="educations" :fields="(educationFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.educations" />
        <RepeatingSection title="Work Experience" :rows="workExperiences" :fields="(workFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.workExperiences" />
        <RepeatingSection title="Civil Service Eligibility" :rows="eligibilities" :fields="(eligibilityFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.eligibilities" />
        <RepeatingSection title="Learning & Development (Trainings)" :rows="trainings" :fields="(trainingFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.trainings" />
        <RepeatingSection title="Voluntary Work" :rows="voluntaryWorks" :fields="(voluntaryFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.voluntaryWorks" />
        <RepeatingSection title="Children" :rows="children" :fields="(childrenFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.children" />
        <RepeatingSection title="Character References" :rows="references" :fields="(referenceFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.references" />
        <RepeatingSection title="Special Skills, Hobbies, Recognitions & Memberships" :rows="skills" :fields="(skillFields as unknown as any[])" :can-edit="editing" :base-url="endpoints.skills" />
    </div>
</template>
