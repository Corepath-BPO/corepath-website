import { reactive } from 'vue';

type ConfirmOptions = {
    title?: string;
    message?: string;
    confirmLabel?: string;
    cancelLabel?: string;
    destructive?: boolean;
};

type ConfirmState = Required<ConfirmOptions> & { open: boolean };

const state = reactive<ConfirmState>({
    open: false,
    title: 'Are you sure?',
    message: '',
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    destructive: true,
});

let resolver: ((value: boolean) => void) | null = null;

function confirm(options: ConfirmOptions = {}): Promise<boolean> {
    state.title = options.title ?? 'Are you sure?';
    state.message = options.message ?? '';
    state.confirmLabel = options.confirmLabel ?? 'Confirm';
    state.cancelLabel = options.cancelLabel ?? 'Cancel';
    state.destructive = options.destructive ?? true;
    state.open = true;

    return new Promise<boolean>((resolve) => {
        resolver = resolve;
    });
}

function settle(value: boolean): void {
    state.open = false;
    resolver?.(value);
    resolver = null;
}

/**
 * Promise-based confirmation dialog. Usage:
 *   const { confirm } = useConfirm();
 *   if (!(await confirm({ title, message }))) return;
 */
export function useConfirm() {
    return { confirm };
}

// Used by the global <ConfirmDialog /> host.
export const confirmState = state;
export const resolveConfirm = settle;
