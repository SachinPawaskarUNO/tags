// Tag colors for both modes. Simple mode picks from the palette below; advanced mode can also
// use any hex color from the color picker. Chips use both helpers, so either kind shows right:
// :class="chipClass(color)" :style="chipStyle(color)"

// The palette, used by TagInputSimple for its swatches. Keep in sync with Tag::COLORS
// in src/Models/Tag.php. Class names are written out in full so Tailwind includes them in the build.
export const tagColors = {
    gray: { chip: 'bg-muted text-muted-foreground', swatch: 'bg-gray-400' },
    red: { chip: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200', swatch: 'bg-red-500' },
    orange: { chip: 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-200', swatch: 'bg-orange-500' },
    yellow: { chip: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950 dark:text-yellow-200', swatch: 'bg-yellow-400' },
    green: { chip: 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200', swatch: 'bg-green-500' },
    blue: { chip: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200', swatch: 'bg-blue-500' },
    purple: { chip: 'bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-200', swatch: 'bg-purple-500' },
};

// Chip classes for a palette color, in either mode, with a 1px border in the chip's text color at
// 12% opacity, so every chip gets an edge that suits its fill. Anything else (no color, or a hex
// color from advanced mode) is gray, and chipStyle() colors hex chips on top.
export function chipClass(color) {
    const palette = tagColors[color] ?? tagColors.gray;

    return `border border-current/[0.12] ${palette.chip}`;
}

// Mix custom hex colors with the theme background for the fill and foreground for the text.
export function chipStyle(color) {
    if (!/^#[0-9a-f]{6}$/i.test(color ?? '')) {
        return undefined;
    }

    const surface = 'var(--background, var(--tags-background, white))';
    const ink = 'var(--foreground, var(--tags-foreground, black))';

    return {
        backgroundColor: `color-mix(in srgb, ${color} 14%, ${surface})`,
        color: `color-mix(in srgb, ${color} 45%, ${ink})`,
    };
}
