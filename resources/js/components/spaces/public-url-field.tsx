import { Check, Copy } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';

export default function PublicUrlField({ url }: { url: string | null }) {
    const [copiedText, copy] = useClipboard();

    const copied = copiedText === url && url !== null;

    return (
        <div className="flex items-start gap-2">
            <div
                aria-label="Public collection URL"
                className="min-w-0 flex-1 rounded-md border border-input bg-transparent px-3 py-1 font-mono text-xs break-all select-text"
            >
                {url ?? 'No public address yet'}
            </div>

            <Button
                type="button"
                variant="outline"
                size="icon"
                disabled={url === null}
                onClick={() => {
                    if (url !== null) {
                        void copy(url);
                    }
                }}
                aria-label={copied ? 'Copied' : 'Copy public URL'}
                title={copied ? 'Copied' : 'Copy public URL'}
            >
                {copied ? (
                    <Check className="text-green-600 dark:text-green-400" />
                ) : (
                    <Copy />
                )}
            </Button>
        </div>
    );
}
