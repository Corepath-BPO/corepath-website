<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import * as adminConsultations from '@/routes/admin/consultations';
import FollowUpField from './FollowUpField.vue';
import OwnerSelect from './OwnerSelect.vue';
import StatusSelect from './StatusSelect.vue';
import type { Change, Consultation, OwnerOption, StatusOption } from './types';

/**
 * One row rendering, shared by the flat table and by each group in the
 * by-status layout, so a lead reads identically wherever it is listed.
 */
defineProps<{
    consultations: Consultation[];
    statuses: StatusOption[];
    owners: OwnerOption[];
}>();

const emit = defineEmits<{
    change: [consultation: Consultation, payload: Change];
    remove: [consultation: Consultation];
}>();
</script>

<template>
    <Table>
        <TableHeader>
            <TableRow>
                <TableHead>Lead</TableHead>
                <TableHead class="hidden lg:table-cell">Looking for</TableHead>
                <TableHead>Status</TableHead>
                <TableHead class="hidden md:table-cell">Owner</TableHead>
                <TableHead>Follow-up</TableHead>
                <TableHead class="hidden sm:table-cell">Received</TableHead>
                <TableHead class="text-right">Actions</TableHead>
            </TableRow>
        </TableHeader>
        <TableBody>
            <TableRow v-for="c in consultations" :key="c.id">
                <TableCell>
                    <Link
                        :href="adminConsultations.show(c.id).url"
                        class="font-medium hover:underline"
                    >
                        {{ c.name }}
                    </Link>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ c.email }}
                        <span v-if="c.company">· {{ c.company }}</span>
                    </p>
                </TableCell>
                <TableCell
                    class="hidden max-w-56 truncate text-muted-foreground lg:table-cell"
                >
                    {{ c.position_wanted ?? '—' }}
                </TableCell>
                <TableCell>
                    <StatusSelect
                        :status="c.status"
                        :statuses="statuses"
                        tinted
                        trigger-class="h-8 w-36 text-xs font-medium"
                        @change="(status) => emit('change', c, { status })"
                    />
                </TableCell>
                <TableCell class="hidden md:table-cell">
                    <OwnerSelect
                        :assigned-to="c.assigned_to"
                        :owner="c.owner"
                        :owners="owners"
                        trigger-class="h-8 w-40 text-xs"
                        @change="
                            (assigned_to) => emit('change', c, { assigned_to })
                        "
                    />
                </TableCell>
                <TableCell>
                    <FollowUpField
                        :consultation="c"
                        input-class="h-8 w-36 text-xs"
                        @change="
                            (follow_up_at) =>
                                emit('change', c, { follow_up_at })
                        "
                    />
                </TableCell>
                <TableCell class="hidden text-muted-foreground sm:table-cell">
                    {{ c.created_at }}
                </TableCell>
                <TableCell class="text-right">
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        :title="`Delete ${c.name}'s request`"
                        @click="emit('remove', c)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </TableCell>
            </TableRow>
        </TableBody>
    </Table>
</template>
