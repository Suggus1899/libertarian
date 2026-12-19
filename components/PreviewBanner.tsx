export function PreviewBanner({
  locale,
  redirectPath,
}: {
  locale: string;
  redirectPath: string;
}) {
  const isEn = locale === 'en';
  return (
    <div
      role="status"
      className="border-b border-dorado/40 bg-dorado/15 px-6 py-3 text-center text-xs font-semibold text-negro"
    >
      {isEn ? 'Draft preview mode (WordPress)' : 'Modo vista previa de borrador (WordPress)'}
      {' · '}
      <a
        href={`/api/exit-preview?redirect=${encodeURIComponent(redirectPath)}`}
        className="underline hover:no-underline"
      >
        {isEn ? 'Exit preview' : 'Salir de vista previa'}
      </a>
    </div>
  );
}
