<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Eye, IdCard, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/StaffController';
import BirthdateInput from '@/components/BirthdateInput.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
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
import { useConfirm } from '@/composables/useConfirm';
import { formatCredits } from '@/lib/leave-credits';
import { dashboard } from '@/routes';
import * as adminStaff from '@/routes/admin/staff';

const { confirm } = useConfirm();

type Staff = {
    id: number;
    name: string;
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
    leave_balance: number;
    onboarded: boolean;
};

defineProps<{
    staff: Staff[];
    departments: { id: number; name: string }[];
    positions: { id: number; title: string; department_id: number | null }[];
    supervisors: { id: number; name: string }[];
}>();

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
    leave_balance: '' as number | '',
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

const remove = async (member: Staff) => {
    const ok = await confirm({
        title: 'Remove staff member?',
        message: `Remove ${member.name}? This permanently deletes their account and all records.`,
        confirmLabel: 'Remove',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(member.id), { preserveScroll: true });
};

const initials = (name: string) =>
    name
        .split(' ')
        .map((p) => p[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();

const statusTone = (status: string) => {
    if (status === 'active') {
        return 'bg-emerald-500/10 text-emerald-600';
    }

    if (status === 'terminated') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600';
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
            v-if="staff.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-sidebar-border/70 bg-card py-20 text-center dark:border-sidebar-border"
        >
            <div
                class="grid h-12 w-12 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <IdCard class="h-5 w-5" />
            </div>
            <p class="text-sm font-medium">No staff yet</p>
            <Button type="button" class="mt-2" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add Staff
            </Button>
        </div>

        <Card v-else class="gap-0 overflow-x-auto py-0">
            <table class="w-full text-sm">
                <thead class="border-b border-sidebar-border/60 bg-muted/30">
                    <tr class="text-xs text-muted-foreground">
                        <th class="px-5 py-3 text-left font-semibold">
                            Employee
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Emp. #
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Department
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Position
                        </th>
                        <th class="px-5 py-3 text-left font-semibold">
                            Leave Credits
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
                    <tr
                        v-for="member in staff"
                        :key="member.id"
                        class="hover:bg-muted/20"
                    >
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <Link
                                    :href="adminStaff.show(member.id).url"
                                    class="grid h-9 w-9 shrink-0 place-items-center overflow-hidden rounded-full bg-primary/10 text-xs font-bold text-primary"
                                >
                                    <img
                                        v-if="member.photo"
                                        :src="member.photo"
                                        :alt="member.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <template v-else>{{
                                        initials(member.name)
                                    }}</template>
                                </Link>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="
                                                adminStaff.show(member.id).url
                                            "
                                            class="font-medium hover:underline"
                                        >
                                            {{ member.name }}
                                        </Link>
                                        <Badge
                                            v-if="!member.onboarded"
                                            variant="secondary"
                                            class="bg-sky-500/10 text-sky-600"
                                        >
                                            Onboarding
                                        </Badge>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ member.email }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 font-mono text-xs">
                            {{ member.employee_number ?? '—' }}
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ member.department_name ?? '—' }}
                        </td>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ member.position_title ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <span class="font-medium">{{
                                formatCredits(member.leave_balance)
                            }}</span>
                            <span class="text-xs text-muted-foreground">
                                days</span
                            >
                        </td>
                        <td class="px-5 py-3">
                            <Badge
                                variant="secondary"
                                :class="[
                                    'capitalize',
                                    statusTone(member.employment_status),
                                ]"
                            >
                                {{ member.employment_status }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <Button as-child variant="outline" size="sm">
                                    <Link
                                        :href="adminStaff.show(member.id).url"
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
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    @click="remove(member)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </td>
                    </tr>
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
                        <Select v-model="form.employment_status">
                            <SelectTrigger id="status" class="mt-2 w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="inactive">
                                    Inactive
                                </SelectItem>
                                <SelectItem value="resigned">
                                    Resigned
                                </SelectItem>
                                <SelectItem value="terminated">
                                    Terminated
                                </SelectItem>
                            </SelectContent>
                        </Select>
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
