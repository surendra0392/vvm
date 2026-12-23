import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { RichTextNode } from '@/types/admin';

type RichTextTheme = 'auto' | 'light' | 'dark';

function renderNode(
    node: RichTextNode,
    key: string,
    theme: RichTextTheme,
): ReactNode {
    const children = (node.children ?? []).map((child, idx) =>
        renderNode(child, `${key}-${idx}`, theme),
    );

    const isDark = theme === 'dark';
    const isLight = theme === 'light';

    const headingColor = isDark
        ? 'text-ivory'
        : isLight
          ? 'text-obsidian'
          : 'text-foreground';
    const bodyColor = isDark
        ? 'text-[#d8d3c8]'
        : isLight
          ? 'text-obsidian/85'
          : 'text-foreground';
    const strongColor = isDark
        ? 'text-ivory'
        : isLight
          ? 'text-obsidian'
          : 'text-foreground';
    const linkColor = isDark
        ? 'text-gold hover:text-champagne'
        : isLight
          ? 'text-[#71511d] hover:text-obsidian'
          : 'text-primary hover:opacity-85';
    const borderColor = isDark
        ? 'border-gold/40'
        : isLight
          ? 'border-[#71511d]/50'
          : 'border-primary';
    const mutedColor = isDark
        ? 'text-silver'
        : isLight
          ? 'text-[#59554d]'
          : 'text-muted-foreground';

    switch (node.type) {
        case 'text':
            return node.text ?? '';
        case 'p':
            return (
                <p key={key} className={cn('leading-relaxed', bodyColor)}>
                    {children}
                </p>
            );
        case 'h2':
            return (
                <h2
                    key={key}
                    className={cn(
                        'pt-2 font-display text-2xl font-semibold tracking-tight',
                        headingColor,
                    )}
                >
                    {children}
                </h2>
            );
        case 'h3':
            return (
                <h3
                    key={key}
                    className={cn(
                        'pt-1 font-display text-xl font-semibold tracking-tight',
                        headingColor,
                    )}
                >
                    {children}
                </h3>
            );
        case 'h4':
            return (
                <h4
                    key={key}
                    className={cn(
                        'font-display text-lg font-semibold',
                        headingColor,
                    )}
                >
                    {children}
                </h4>
            );
        case 'ul':
            return (
                <ul
                    key={key}
                    className={cn('list-disc space-y-2 pl-6', bodyColor)}
                >
                    {children}
                </ul>
            );
        case 'ol':
            return (
                <ol
                    key={key}
                    className={cn('list-decimal space-y-2 pl-6', bodyColor)}
                >
                    {children}
                </ol>
            );
        case 'li':
            return (
                <li key={key} className="leading-relaxed">
                    {children}
                </li>
            );
        case 'blockquote':
            return (
                <blockquote
                    key={key}
                    className={cn(
                        'my-4 border-l-2 pl-5 italic',
                        borderColor,
                        mutedColor,
                    )}
                >
                    {children}
                </blockquote>
            );
        case 'hr':
            return (
                <hr
                    key={key}
                    className={cn(
                        'my-6',
                        isDark ? 'border-white/12' : 'border-border',
                    )}
                />
            );
        case 'br':
            return <br key={key} />;
        case 'strong':
            return (
                <strong key={key} className={cn('font-semibold', strongColor)}>
                    {children}
                </strong>
            );
        case 'em':
            return (
                <em key={key} className="italic">
                    {children}
                </em>
            );
        case 'u':
            return (
                <u key={key} className="underline decoration-primary/70">
                    {children}
                </u>
            );
        case 'a': {
            const href = node.href ?? '#';
            const isExternal = node.target === '_blank';
            return (
                <a
                    key={key}
                    href={href}
                    target={isExternal ? '_blank' : undefined}
                    rel={isExternal ? 'noopener noreferrer' : undefined}
                    className={cn(
                        'font-medium underline underline-offset-4 transition-colors',
                        linkColor,
                    )}
                >
                    {children}
                </a>
            );
        }
        case 'img': {
            if (!node.src) {
                return (
                    <span
                        key={key}
                        className="inline-flex items-center rounded border border-border bg-muted px-2.5 py-1 text-xs text-muted-foreground"
                    >
                        {node.alt
                            ? `[Unavailable image: ${node.alt}]`
                            : '[Unavailable media asset]'}
                    </span>
                );
            }
            return (
                <figure key={key} className="my-5">
                    <img
                        src={node.src}
                        alt={node.alt ?? ''}
                        loading="lazy"
                        decoding="async"
                        className="max-h-96 w-auto rounded-md border border-border object-contain"
                    />
                    {node.alt ? (
                        <figcaption className={cn('mt-2 text-xs', mutedColor)}>
                            {node.alt}
                        </figcaption>
                    ) : null}
                </figure>
            );
        }
        default:
            return children.length > 0 ? (
                <span key={key}>{children}</span>
            ) : null;
    }
}

/**
 * Shared SSR-safe AST rich text renderer (zero `dangerouslySetInnerHTML`, zero TipTap bundle import).
 * Consumes `RichTextSanitizer::toAst()` output across both admin previews and public editorial pages.
 */
export default function RichTextRenderer({
    nodes,
    theme = 'auto',
    className,
    emptyText,
}: {
    nodes: RichTextNode[] | null | undefined;
    theme?: RichTextTheme;
    className?: string;
    emptyText?: string;
}) {
    if (!nodes || nodes.length === 0) {
        return emptyText ? (
            <p className="text-sm text-muted-foreground italic">{emptyText}</p>
        ) : null;
    }

    return (
        <div
            className={cn(
                'max-w-[68ch] space-y-4 text-[15px] sm:text-base',
                className,
            )}
        >
            {nodes.map((node, index) => renderNode(node, `rt-${index}`, theme))}
        </div>
    );
}
