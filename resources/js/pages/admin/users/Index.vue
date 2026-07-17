<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Check,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import { dashboard } from '@/routes';
import * as adminUsers from '@/routes/admin/users';

const props = defineProps<{
    users: Array<{
        id: number;
        name: string;
        email: string;
        is_admin: boolean;
        module_access: string[] | null;
        email_verified_at: string | null;
        created_at: string;
    }>;
}>();

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id ?? null);

const { confirm } = useConfirm();

const search = ref('');

const moduleOptions = [
    { value: 'hr', label: 'Human Resources' },
    { value: 'recruitment', label: 'Recruitment' },
    { value: 'inventory', label: 'Inventory' },
    { value: 'company', label: 'Company Settings' },
];

const filteredUsers = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (!term) {
        return props.users;
    }

    return props.users.filter((user) =>
        [user.name, user.email, user.is_admin ? 'admin' : 'user']
            .filter(Boolean)
            .some((value) => value.toLowerCase().includes(term)),
    );
});

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    is_admin: true,
    module_access: ['hr', 'recruitment', 'company', 'inventory'] as string[],
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.is_admin = true;
    form.module_access = ['hr', 'recruitment', 'company', 'inventory'];
    dialogOpen.value = true;
};

const openEdit = (user: (typeof props.users)[number]) => {
    editingId.value = user.id;
    form.reset();
    form.name = user.name;
    form.email = user.email;
    form.is_admin = user.is_admin;
    form.module_access = user.module_access ?? [];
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

const remove = async (user: (typeof props.users)[number]) => {
    const ok = await confirm({
        title: 'Delete user?',
        message: `Delete ${user.name}'s account? This permanently removes the account and all of their records.`,
        confirmLabel: 'Delete',
    });

    if (!ok) {
        return;
    }

    router.delete(destroy.url(user.id), { preserveScroll: true });
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Users', href: adminUsers.index() },
        ],
    },
});

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
</script>

<template>
    <Head title="Users" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <PageHeader
            title="Users"
            description="Portal accounts and admin privileges. To onboard staff with an employee profile, use the Staff page."
        />

        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end"
        >
            <div class="relative w-full sm:max-w-xs">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search users..."
                    class="pl-9"
                />
            </div>
            <Button type="button" @click="openCreate">
                <Plus class="h-4 w-4" />
                Add User
            </Button>
        </div>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-sidebar-border/70 bg-muted/30 text-xs font-bold tracking-wider uppercase dark:border-sidebar-border"
                    >
                        <tr>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Verified</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Modules</th>
                            <th class="px-5 py-3">Joined</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border"
                    >
                        <tr
                            v-for="user in filteredUsers"
                            :key="user.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-5 py-3 font-medium">
                                {{ user.name }}
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ user.email }}
                            </td>
                            <td class="px-5 py-3">
                                <Check
                                    v-if="user.email_verified_at"
                                    class="h-4 w-4 text-emerald-500"
                                />
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span
                                    v-if="user.is_admin"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-bold text-primary"
                                >
                                    <ShieldCheck class="h-3 w-3" />
                                    Admin
                                </span>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    User
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <div
                                    v-if="user.is_admin"
                                    class="flex flex-wrap gap-1"
                                >
                                    <span
                                        v-if="
                                            (user.module_access ?? [])
                                                .length === moduleOptions.length
                                        "
                                        class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                                    >
                                        All
                                    </span>
                                    <span
                                        v-for="value in user.module_access ??
                                        []"
                                        v-else
                                        :key="value"
                                        class="rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary"
                                    >
                                        {{
                                            moduleOptions.find(
                                                (m) => m.value === value,
                                            )?.label ?? value
                                        }}
                                    </span>
                                </div>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    —
                                </span>
                            </td>
                            <td class="px-5 py-3 text-muted-foreground">
                                {{ formatDate(user.created_at) }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="openEdit(user)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        v-if="user.id !== currentUserId"
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="remove(user)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="filteredUsers.length === 0"
                class="px-5 py-12 text-center text-sm text-muted-foreground"
            >
                {{
                    search
                        ? 'No users match your search.'
                        : 'No users registered yet.'
                }}
            </div>
        </div>

        <Dialog
            :open="dialogOpen"
            @update:open="(v) => (v ? (dialogOpen = true) : closeDialog())"
        >
            <DialogContent class="sm:max-w-lg">
                <form class="space-y-5" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>
                            {{ editingId === null ? 'Add User' : 'Edit User' }}
                        </DialogTitle>
                        <DialogDescription>
                            {{
                                editingId === null
                                    ? 'Create a portal account. Toggle administrator access for HR/admin users.'
                                    : 'Update the account. Leave the password blank to keep it unchanged.'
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
                        <div>
                            <label class="text-sm font-medium" for="password">
                                {{
                                    editingId === null
                                        ? 'Password'
                                        : 'New Password'
                                }}
                            </label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                class="mt-2"
                            />
                            <InputError
                                class="mt-2"
                                :message="form.errors.password"
                            />
                        </div>
                        <div>
                            <label
                                class="text-sm font-medium"
                                for="password_confirmation"
                            >
                                Confirm Password
                            </label>
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="mt-2"
                            />
                        </div>
                    </div>

                    <label class="flex items-center gap-3 text-sm">
                        <input
                            v-model="form.is_admin"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Administrator access
                    </label>

                    <div v-if="form.is_admin" class="space-y-2">
                        <p class="text-sm font-medium">Module Access</p>
                        <p class="text-xs text-muted-foreground">
                            Which admin workspaces this user can open.
                        </p>
                        <div class="grid gap-2 sm:grid-cols-3">
                            <label
                                v-for="option in moduleOptions"
                                :key="option.value"
                                class="flex items-center gap-2 rounded-md border border-input px-3 py-2 text-sm"
                            >
                                <input
                                    v-model="form.module_access"
                                    type="checkbox"
                                    :value="option.value"
                                    class="size-4 rounded border-input"
                                />
                                {{ option.label }}
                            </label>
                        </div>
                        <InputError
                            class="mt-1"
                            :message="form.errors.module_access"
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
                                      ? 'Create User'
                                      : 'Save'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
