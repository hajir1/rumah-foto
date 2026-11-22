import { cn } from '@/lib/utils';

type SectionHeadingProps = {
    title: string;
    description?: string;
    as?: 'h1' | 'h2';
    className?: string;
};

/** Centered section title from the Figma home ("OUR VARIATION STUDIOS", "GALLERY", ...). */
export default function SectionHeading({ title, description, as: Tag = 'h2', className }: SectionHeadingProps) {
    return (
        <div className={cn('mx-auto max-w-[977px] text-center leading-display text-brand', className)}>
            <Tag className="text-[32px] font-bold uppercase sm:text-[44px] lg:text-[60px]">{title}</Tag>
            {description && (
                <p className="mt-3 text-base leading-[1.3] font-medium sm:text-lg lg:mt-[10px] lg:text-[20px] lg:leading-display">
                    {description}
                </p>
            )}
        </div>
    );
}
