type WpPageContentProps = {
  html: string;
};

/**
 * Renders the section blocks provided by WordPress. The GraphQL resolver applies
 * wp_kses_post before this HTML reaches the Next.js frontend.
 */
export function WpPageContent({ html }: WpPageContentProps) {
  return (
    <div
      className="lf-wp-page-content"
      dangerouslySetInnerHTML={{ __html: html }}
    />
  );
}
