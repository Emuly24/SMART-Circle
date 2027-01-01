/** The small part of the notes markup that made-up questions need: letters above and below, fractions, bold. Everything is escaped first. */
export function inline(text) {
    return String(text)
        .replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\^\{([^}]{1,20})\}/g, '<sup>$1</sup>')
        .replace(/\^(-?[0-9a-zA-Z+]{1,6})/g, '<sup>$1</sup>')
        .replace(/_\{([^}]{1,20})\}/g, '<sub>$1</sub>')
        .replace(/([A-Za-z)\]])_([0-9]{1,3})/g, '$1<sub>$2</sub>')
        .replace(/frac\{([^{}]{1,60})\}\{([^{}]{1,60})\}/g, '<span class="frac"><span class="frac__n">$1</span><span class="frac__d">$2</span></span>');
}
