import type { ReactNode } from 'react';

/**
 * Renders lightweight inline markup (<br/>, </br>, <em>...</em>, <strong>...</strong>)
 * from CMS strings without dangerouslySetInnerHTML.
 */
export function renderRichInline(text: string): ReactNode[] {
  const tokens = text.split(/(<\/?br\s*\/?>|<em>[\s\S]*?<\/em>|<strong>[\s\S]*?<\/strong>)/gi);
  return tokens.map((token, idx) => {
    if (/^<\/?br\s*\/?>$/i.test(token)) {
      return <br key={idx} />;
    }
    const emMatch = token.match(/^<em>([\s\S]*?)<\/em>$/i);
    if (emMatch) {
      return (
        <em key={idx} className="italic text-dorado">
          {emMatch[1]}
        </em>
      );
    }
    const strongMatch = token.match(/^<strong>([\s\S]*?)<\/strong>$/i);
    if (strongMatch) {
      return (
        <strong key={idx} className="font-semibold text-negro">
          {strongMatch[1]}
        </strong>
      );
    }
    return token;
  });
}
