import Link from 'next/link';

export default function SectionHeading({
  eyebrow,
  title,
  description,
  actionHref,
  actionLabel,
}: {
  eyebrow: string;
  title: string;
  description?: string;
  actionHref?: string;
  actionLabel?: string;
}) {
  return (
    <div className="section-heading">
      <div>
        <p className="eyebrow">{eyebrow}</p>
        <h2>{title}</h2>
        {description && <p className="section-heading__description">{description}</p>}
      </div>
      {actionHref && actionLabel && <Link className="text-link" href={actionHref}>{actionLabel} <span aria-hidden="true">↗</span></Link>}
    </div>
  );
}
