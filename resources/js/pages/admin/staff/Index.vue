<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ChevronRight,
    ChevronsUpDown,
    Eye,
    IdCard,
    Pencil,
    Plus,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/StaffController';
import BirthdateInput from '@/components/BirthdateInput.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import StaffIdentity from '@/components/StaffIdentity.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    employmentStatusLabel,
    employmentStatusOptions,
    employmentStatusTone,
} from '@/lib/employment-status';
import { formatCredits } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as adminDocuments from '@/routes/admin/documents';
import * as adminStaff from '@/routes/admin/staff';

type Staff = {
    documents_submitted: number;
    documents_applicable: number;
    id: number;
    name: string;
    display_name: string;
    email: string;
    photo: string | null;
    employee_number: string | null;
    department_id: number | null;
    department_name: string | null;
    position_id: number | null;
    position_title: string | null;
    supervisor_id: number | null;
    supervisor_name: string | null;
    phone: string | null;
    hire_date: string | null;
    birthdate: string | null;
    employment_status: string;
    separated_on: string | null;
    leave_balance: number;
    onboarded: boolean;
    awaiting_declaration: boolean;
    age: number | null;
    generation: string | null;
    generation_years: string | null;
    sex: string | null;
    civil_status: string | null;
    religion: string | null;
    citizenship: string | null;
    place_of_birth: string | null;
};

const props = defineProps<{
    staff: Staff[];
    departments: { id: number; name: string }[];
    positions: { id: number; title: string; department_id: number | null }[];
    supervisors: { id: number; name: string }[];
    /** Set when the dashboard sent the reader here to see one queue. */
    filter: 'awaiting-declaration' | 'not-onboarded' | null;
}>();

/** What the list is narrowed to, said plainly at the top of the page. */
const activeFilter = computed<string | null>(() => {
    if (props.filter === 'awaiting-declaration') {
        return 'staff who have been asked to declare their 201 file and have not';
    }

    if (props.filter === 'not-onboarded') {
        return 'staff whose account was created but never signed in';
    }

    return null;
});

/** Rows opened to show where the employee sits and their leave credits. */
const expanded = ref(new Set<number>());

const isExpanded = (id: number) => expanded.value.has(id);

const toggleExpanded = (id: number) => {
    const next = new Set(expanded.value);

    if (!next.delete(id)) {
        next.add(id);
    }

    expanded.value = next;
};

const allExpanded = computed(
    () =>
        props.staff.length > 0 &&
        props.staff.every((member) => expanded.value.has(member.id)),
);

const toggleAll = () => {
    expanded.value = allExpanded.value
        ? new Set()
        : new Set(props.staff.map((member) => member.id));
};

/** What a collapsed row keeps out of the way: where they sit and their credits. */
const employmentFields = (member: Staff) => [
    { label: 'Emp. #', value: member.employee_number },
    { label: 'Department', value: member.department_name },
    { label: 'Position', value: member.position_title },
    {
        label: 'Leave Credits',
        value: `${formatCredits(member.leave_balance)} days`,
    },
];

/** Birthdays as the staff sheet writes them: 10/31/1990. */
const formatBirthday = (iso: string | null) =>
    iso === null
        ? null
        : new Date(iso + 'T00:00:00').toLocaleDateString('en-US', {
              month: 'numeric',
              day: 'numeric',
              year: 'numeric',
          });

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    email: '',
    employee_number: '',
    department_id: '' as number | '' | null,
    position_id: '' as number | '' | null,
    supervisor_id: '' as number | '' | null,
    hire_date: '',
    birthdate: '',
    phone: '',
    employment_status: 'active',
    separated_on: '',
    leave_balance: '' as number | '',
});

/** Only a departure has a leaving date, so only a departure asks for one. */
const hasLeft = computed(() => form.employment_status !== 'active');

const statusValue = computed({
    get: () => form.employment_status,
    set: (value: string) => {
        form.employment_status = value;

        // Reinstated: the date is cleared with the status rather than being
        // left in a hidden field to be posted back on the next save.
        if (value === 'active') {
            form.separated_on = '';
        }
    },
});

const departmentValue = computed({
    get: () =>
        form.department_id === '' || form.department_id === null
            ? 'none'
            : String(form.department_id),
    set: (value: string) => {
        form.department_id = value === 'none' ? '' : Number(value);
    },
});

const positionValue = computed({
    get: () =>
        form.position_id === '' || form.position_id === null
            ? 'none'
            : String(form.position_id),
    set: (value: string) => {
        form.position_id = value === 'none' ? '' : Number(value);
    },
});

const supervisorValue = computed({
    get: () =>
        form.supervisor_id === '' || form.supervisor_id === null
            ? 'none'
            : String(form.supervisor_id),
    set: (value: string) => {
        form.supervisor_id = value === 'none' ? '' : Number(value);
    },
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    dialogOpen.value = true;
};

const openEdit = (member: Staff) => {
    editingId.value = member.id;
    form.name = member.name;
    form.email = member.email;
    form.employee_number = member.employee_number ?? '';
    form.department_id = member.department_id ?? '';
    form.position_id = member.position_id ?? '';
    form.supervisor_id = member.supervisor_id ?? '';
    form.hire_date = member.hire_date ?? '';
    form.birthdate = member.birthdate ?? '';
    form.phone = member.phone ?? '';
    form.employment_status = member.employment_status;
    form.separated_on = member.separated_on ?? '';
    dialogOpen.value = true;
};

const closeDialog = () => {
    dialogOpen.value = false;
    editingId.value = null;
    form.reset();
};

const submit = () => {
    const onSuccess = () => closeDialog();

    if (editingId.value !== null) {
        form.put(update.url(editingId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    form.post(store.url(), { preserveScroll: true, onSuccess });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Employees', href: adminStaff.index() },
        ],
    },
});
</script>

<template>
    <Head title="Employees" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Employees"
            description="Add team members with their basic details. They receive a welcome email with a temporary password and complete their own profile on first login."
        >
            <template #actions>
                <Button type="button" variant="secondary" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add Staff
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="activeFilter"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm"
        >
            <p>
                Showing
                <span class="font-semibold">{{ staff.length }}</span>
                {{ activeFilter }}.
            </p>
            <Button as-child variant="outline" size="sm">
                <Link :href="adminStaff.index().url">Show all staff</Link>
            </Button>
        </div>

        <EmptyState
            v-if="staff.length === 0"
            :icon="IdCard"
            :title="activeFilter ? 'Nobody in this queue' : 'No staff yet'"
        >
            <Button v-if="activeFilter" as-child variant="outline">
                <Link :href="adminStaff.index().url">Show all staff</Link>
            </Button>
            <Button v-else type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Staff
            </Button>
        </EmptyState>

        <div v-if="staff.length > 0" class="-mb-3 flex justify-end">
            <Button type="button" variant="ghost" size="sm" @click="toggleAll">
                <ChevronsUpDown class="h-4 w-4" />
                {{ allExpanded ? 'Collapse all' : 'Expand all' }}
            </Button>
        </div>

        <Card v-if="staff.length > 0" class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs whitespace-nowrap text-muted-foreground">
                        <th class="w-10 py-3 pl-3">
                            <span class="sr-only">Details</span>
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Birthday
                        </th>
                        <th class="px-4 py-3 text-right font-semibold">Age</th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Generation
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Gender
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Civil Status
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Religion
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Citizenship
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Birthplace
                        </th>
                        <th class="px-4 py-3 text-left font-semibold">
                            Documents
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Status
                        </th>
                        <th class="px-5 py-3 text-right font-semibold">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sidebar-border/60">
                    <template v-for="member in staff" :key="member.id">
                        <tr class="hover:bg-muted/20">
                            <td class="py-3 pl-3 align-middle">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7"
                                    :aria-expanded="isExpanded(member.id)"
                                    :aria-label="`${isExpanded(member.id) ? 'Hide' : 'Show'} employment details for ${member.display_name}`"
                                    @click="toggleExpanded(member.id)"
                                >
                                    <ChevronRight
                                        class="h-4 w-4 transition-transform"
                                        :class="{
                                            'rotate-90': isExpanded(member.id),
                                        }"
                                    />
                                </Button>
                            </td>
                            <td class="px-5 py-3">
                                <StaffIdentity
                                    :name="member.display_name"
                                    :photo="member.photo"
                                    :secondary="member.email"
                                    :href="adminStaff.show(member.id).url"
                                >
                                    <template #badge>
                                        <Badge
                                            v-if="!member.onboarded"
                                            variant="secondary"
                                            class="bg-sky-500/10 text-sky-600"
                                        >
                                            Onboarding
                                        </Badge>
                                        <Badge
                                            v-if="member.awaiting_declaration"
                                            variant="secondary"
                                            class="bg-amber-500/10 text-amber-600"
                                        >
                                            Awaiting declaration
                                        </Badge>
                                    </template>
                                </StaffIdentity>
                            </td>
                            <td
                                class="px-4 py-3 whitespace-nowrap tabular-nums"
                            >
                                {{ formatBirthday(member.birthdate) ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ member.age ?? '—' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <template v-if="member.generation">
                                    {{ member.generation }}
                                    <span
                                        class="block text-xs text-muted-foreground"
                                        >{{ member.generation_years }}</span
                                    >
                                </template>
                                <template v-else>—</template>
                            </td>
                            <td class="px-4 py-3">
                                {{ member.sex ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ member.civil_status ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ member.religion ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ member.citizenship ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ member.place_of_birth ?? '—' }}
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                <span
                                    v-if="member.employment_status !== 'active'"
                                    class="text-muted-foreground"
                                    >—</span
                                >
                                <Link
                                    v-else
                                    :href="adminDocuments.index().url"
                                    :class="
                                        member.documents_submitted <
                                        member.documents_applicable
                                            ? 'text-amber-600'
                                            : 'text-emerald-600'
                                    "
                                    class="hover:underline"
                                >
                                    {{ member.documents_submitted }} /
                                    {{ member.documents_applicable }}
                                </Link>
                            </td>
                            <td class="px-5 py-3">
                                <Badge
                                    variant="secondary"
                                    :class="
                                        employmentStatusTone(
                                            member.employment_status,
                                        )
                                    "
                                >
                                    {{
                                        employmentStatusLabel(
                                            member.employment_status,
                                        )
                                    }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        as-child
                                        variant="outline"
                                        size="sm"
                                    >
                                        <Link
                                            :href="
                                                adminStaff.show(member.id).url
                                            "
                                        >
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(member)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="isExpanded(member.id)" class="bg-muted/10">
                            <td></td>
                            <td colspan="12" class="px-5 pt-1 pb-4">
                                <dl
                                    class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4"
                                >
                                    <div
                                        v-for="field in employmentFields(
                                            member,
                                        )"
                                        :key="field.label"
                                    >
                                        <dt
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ field.label }}
                                        </dt>
                                        <dd>{{ field.value ?? '—' }}</dd>
                                    </div>
                                </dl>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </Card>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-xl">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{
                                editingId === null
                                    ? 'Add Staff Member'
                                    : 'Edit Staff Member'
                            }}
                        </DialogTitle>
                        <DialogDescription>
                            {{
                                editingId === null
                                    ? 'Enter the essentials. The rest is collected during onboarding.'
                                    : 'Update assignment and employment details.'
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="name">
                                Full Name
                            </label>
                            <Input id="name" v-model="form.name" class="mt-2" />
                            <InputError
                                class="mt-2"
                                :message="form.errors.name"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="email">
                                Email
                            </label>
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.email"
                            />
                        </div>
                    </div>

                    <div>
                        <label
                            class="text-sm font-medium"
                            for="employee_number"
                        >
                            Employee ID
                        </label>
                        <Input
                            id="employee_number"
                            v-model="form.employee_number"
                            class="mt-2"
                            placeholder="e.g. EMP-1024"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Leave blank if not yet assigned — the staff member
                            can be asked to provide it during onboarding, or you
                            can set it later.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.employee_number"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="department">
                                Department
                            </label>
                            <Select v-model="departmentValue">
                                <SelectTrigger
                                    id="department"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue placeholder="— Unassigned —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        — Unassigned —
                                    </SelectItem>
                                    <SelectItem
                                        v-for="d in departments"
                                        :key="d.id"
                                        :value="String(d.id)"
                                    >
                                        {{ d.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="position">
                                Position
                            </label>
                            <Select v-model="positionValue">
                                <SelectTrigger
                                    id="position"
                                    class="mt-2 w-full"
                                >
                                    <SelectValue placeholder="— Unassigned —" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        — Unassigned —
                                    </SelectItem>
                                    <SelectItem
                                        v-for="p in positions"
                                        :key="p.id"
                                        :value="String(p.id)"
                                    >
                                        {{ p.title }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="supervisor">
                            Supervisor
                        </label>
                        <Select v-model="supervisorValue">
                            <SelectTrigger id="supervisor" class="mt-2 w-full">
                                <SelectValue placeholder="— None —" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">— None —</SelectItem>
                                <SelectItem
                                    v-for="s in supervisors"
                                    :key="s.id"
                                    :value="String(s.id)"
                                >
                                    {{ s.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="mt-2 text-xs text-muted-foreground">
                            Who approves this person's leave. Leave it on — None
                            — for staff placed with a client: their applications
                            go to the administrators instead.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.supervisor_id"
                        />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium" for="hire_date">
                                Hire Date
                            </label>
                            <Input
                                id="hire_date"
                                v-model="form.hire_date"
                                type="date"
                                class="mt-2"
                            />
                        </div>
                        <div>
                            <label class="text-sm font-medium" for="phone">
                                Phone
                            </label>
                            <Input
                                id="phone"
                                v-model="form.phone"
                                class="mt-2"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="birthdate">
                            Birthdate
                        </label>
                        <BirthdateInput
                            id="birthdate"
                            v-model="form.birthdate"
                            class="mt-2"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Drives the birthday calendar. Saved to the 201 File
                            too, so the two never disagree.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.birthdate"
                        />
                    </div>

                    <div v-if="editingId === null">
                        <label class="text-sm font-medium" for="leave_balance">
                            Starting Leave Credits (days)
                        </label>
                        <Input
                            id="leave_balance"
                            v-model="form.leave_balance"
                            type="number"
                            step="0.01"
                            min="0"
                            max="999"
                            placeholder="0"
                            class="mt-2"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Optional. Credits also accrue automatically each
                            month.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.leave_balance"
                        />
                    </div>

                    <div v-if="editingId !== null">
                        <label class="text-sm font-medium" for="status">
                            Employment Status
                        </label>
                        <Select v-model="statusValue">
                            <SelectTrigger id="status" class="mt-2 w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in employmentStatusOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!--
                        The date the employment ended, not the date HR got
                        round to recording it: turnover is charted by quarter
                        from this field, so a departure entered late would sit
                        in the wrong quarter if the form stamped today.
                    -->
                    <div v-if="editingId !== null && hasLeft">
                        <label class="text-sm font-medium" for="separated_on">
                            Last Day of Employment
                        </label>
                        <Input
                            id="separated_on"
                            v-model="form.separated_on"
                            type="date"
                            class="mt-2"
                        />
                        <p class="mt-1 text-xs text-muted-foreground">
                            Their actual last day — the date the turnover chart
                            counts this departure in. Left blank on a new
                            departure, today is used.
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.separated_on"
                        />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="closeDialog"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : editingId === null
                                      ? 'Add & Send Invite'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
