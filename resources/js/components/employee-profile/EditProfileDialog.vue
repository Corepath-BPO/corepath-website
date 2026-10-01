<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { EmployeeProfileData } from '@/types/employee-profile';

const MAX_INTERESTS = 10;

const props = defineProps<{
    profile: EmployeeProfileData;
    endpoint: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({
    about_me: props.profile.about_me ?? '',
    personal_quote: props.profile.personal_quote ?? '',
    interests: [...props.profile.interests],
    skills: props.profile.skills.map((skill) => ({
        id: skill.id,
        name: skill.name,
        level: skill.level,
    })),
});

const newInterest = ref('');

/**
 * Skill errors arrive keyed per row ("skills.0.id"), e.g. when a skill was
 * removed from the Information Sheet while this dialog was open. Shown once
 * under the list rather than silently keeping the dialog open.
 */
const skillsError = computed(() =>
    Object.entries(form.errors).find(([key]) => key.startsWith('skills'))
        ? 'A skill changed since this was opened. Close and reopen to refresh.'
        : undefined,
);

function addInterest(): void {
    const value = newInterest.value.trim();
    const alreadyListed = form.interests.some(
        (interest) => interest.toLowerCase() === value.toLowerCase(),
    );

    if (
        value !== '' &&
        !alreadyListed &&
        form.interests.length < MAX_INTERESTS
    ) {
        form.interests.push(value);
    }

    newInterest.value = '';
}

/** Clicking the current level again clears it. */
function setLevel(index: number, level: number): void {
    const skill = form.skills[index];
    skill.level = skill.level === level ? null : level;
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        skills: data.skills.map(({ id, level }) => ({ id, level })),
    })).put(props.endpoint, {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Edit profile</DialogTitle>
                <DialogDescription>
                    How you are described on the profile. This is not part of
                    the certified 201 File, so it can change any time.
                </DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-5" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="profile-about-me">About me</Label>
                    <Textarea
                        id="profile-about-me"
                        v-model="form.about_me"
                        rows="4"
                        maxlength="2000"
                    />
                    <InputError :message="form.errors.about_me" />
                </div>

                <div class="grid gap-2">
                    <Label for="profile-quote">Personal quote</Label>
                    <Input
                        id="profile-quote"
                        v-model="form.personal_quote"
                        maxlength="255"
                    />
                    <InputError :message="form.errors.personal_quote" />
                </div>

                <div class="grid gap-2">
                    <Label for="profile-interest">Interests</Label>
                    <div
                        v-if="form.interests.length"
                        class="flex flex-wrap gap-2"
                    >
                        <Badge
                            v-for="(interest, index) in form.interests"
                            :key="interest"
                            variant="secondary"
                            class="gap-1 pr-1"
                        >
                            {{ interest }}
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-4 rounded-full"
                                :aria-label="`Remove ${interest}`"
                                @click="form.interests.splice(index, 1)"
                            >
                                <X class="size-3" />
                            </Button>
                        </Badge>
                    </div>
                    <div class="flex gap-2">
                        <Input
                            id="profile-interest"
                            v-model="newInterest"
                            maxlength="40"
                            placeholder="e.g. Photography"
                            :disabled="form.interests.length >= MAX_INTERESTS"
                            @keydown.enter.prevent="addInterest"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="form.interests.length >= MAX_INTERESTS"
                            @click="addInterest"
                        >
                            Add
                        </Button>
                    </div>
                    <InputError :message="form.errors.interests" />
                </div>

                <div v-if="form.skills.length" class="grid gap-2">
                    <Label>Skill level</Label>
                    <p class="text-xs text-muted-foreground">
                        Skills themselves are added on the Information Sheet.
                        Click a level again to clear it.
                    </p>
                    <div
                        v-for="(skill, index) in form.skills"
                        :key="skill.id"
                        class="flex items-center justify-between gap-3"
                    >
                        <span class="min-w-0 truncate text-sm">
                            {{ skill.name }}
                        </span>
                        <div class="flex shrink-0">
                            <Button
                                v-for="level in 5"
                                :key="level"
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                :aria-label="`Set ${skill.name} to level ${level}`"
                                :aria-pressed="skill.level === level"
                                @click="setLevel(index, level)"
                            >
                                <span
                                    class="size-3 rounded-full"
                                    :class="
                                        skill.level && level <= skill.level
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/25'
                                    "
                                />
                            </Button>
                        </div>
                    </div>
                    <InputError :message="skillsError" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        Save profile
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
