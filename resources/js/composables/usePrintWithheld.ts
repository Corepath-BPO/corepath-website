import { onMounted, onUnmounted } from 'vue';

/**
 * Withholds the page from print for as long as the component is mounted.
 *
 * "Print" and "Save as PDF" are the same browser dialog, so a page that
 * prints is a page that can be copied and handed on. The company handbook is
 * read on screen; this marks the document so the print stylesheet in app.css
 * blanks it and prints a line saying who to ask instead.
 *
 * The flag goes on <html> rather than on a wrapper element because a policy
 * can also be read in a dialog, and a dialog is teleported to <body> where a
 * `print:hidden` on the page's own tree would never reach it.
 */
export function usePrintWithheld(): void {
    onMounted(() => {
        document.documentElement.setAttribute('data-print-withheld', '');
    });

    onUnmounted(() => {
        document.documentElement.removeAttribute('data-print-withheld');
    });
}
