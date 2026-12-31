// Which theme a board starts with. The admin preview always stays Classic and never
// reads the saved choice; the player pages follow the saved choice and the picker.
import { getTheme } from './themes.js';

export function boardThemeOptions({ preview = false } = {}, storage) {
    if (preview) {
        return { theme: 'classic', followTheme: false };
    }

    return { theme: getTheme(storage), followTheme: true };
}
