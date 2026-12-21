import { cn } from "@/lib/utils";

import {
    ORIGIN_LABELS,
    SOURCE_HINTS,
    SOURCE_LABELS,
    type DatasetSource,
} from "./columns";

export interface TrainingGroup {
    source: DatasetSource;
    origin: string | null;
    split: "train" | "val" | "test";
    pages: number;
    cells: number;
}

/** The filters that list one set's pages. */
export interface SetFilter {
    source?: string[];
    origin?: string[];
    split?: string[];
    status?: string[];
}

interface Item {
    key: string;
    label: string;
    hint: string;
    pages: number;
    cells: number;
    filter: SetFilter;
}

type Role = "train" | "test" | "unused";

/** Which part of a training run a set is: see distill/kaggle_h7.sh in braille-mobile-model. */
function roleOf(g: TrainingGroup): Role {
    if (g.source === "phone") return g.split === "test" ? "test" : "train";
    if (g.origin === "old_train") return "train";
    if (g.origin === "old_val") return "unused";
    return "test";
}

function itemOf(g: TrainingGroup): Item {
    if (g.source === "phone") {
        const test = g.split === "test";
        return {
            key: `phone-${g.split}`,
            label: test ? "Hand-labeled test" : "Hand-labeled",
            hint: test
                ? "Labeled test pages of people never trained on (human_test)"
                : "Labeled train pages; a few people’s are held out at export to pick the best epoch",
            pages: g.pages,
            cells: g.cells,
            filter: { source: ["phone"], split: [g.split], status: ["done"] },
        };
    }
    const origin = g.origin ?? "";
    return {
        key: `${g.source}-${origin}`,
        label:
            origin === "old_train"
                ? SOURCE_LABELS[g.source]
                : (ORIGIN_LABELS[origin] ?? origin),
        hint:
            origin === "old_val"
                ? `${SOURCE_LABELS[g.source]}: the old set’s validation pages, not used since H1`
                : origin === "old_train"
                  ? `${SOURCE_HINTS[g.source]} (old train set)`
                  : `${SOURCE_HINTS[g.source]} (benchmark ${origin})`,
        pages: g.pages,
        cells: g.cells,
        filter: { source: [g.source], origin: [origin] },
    };
}

/** Merges groups that show as one item (old val of two sources). */
function items(groups: TrainingGroup[], role: Role): Item[] {
    const byKey = new Map<string, Item>();
    for (const g of groups.filter((g) => roleOf(g) === role)) {
        const item =
            role === "unused"
                ? {
                      ...itemOf(g),
                      key: "old_val",
                      label: "Old val set",
                      hint: "The old sets’ validation pages, not used since H1",
                      filter: { origin: ["old_val"] },
                  }
                : itemOf(g);
        const had = byKey.get(item.key);
        byKey.set(
            item.key,
            had
                ? {
                      ...had,
                      pages: had.pages + item.pages,
                      cells: had.cells + item.cells,
                  }
                : item,
        );
    }
    return [...byKey.values()].sort((a, b) => b.pages - a.pages);
}

const number = (n: number) => n.toLocaleString();
const sum = (list: Item[], key: "pages" | "cells") =>
    list.reduce((s, i) => s + i[key], 0);

/**
 * What a training run uses, set by set: what the models train on, what they
 * are tested on, and what is kept but not used. A set lists its pages.
 */
export function TrainingSummary({
    groups,
    active,
    onSelect,
}: {
    groups: TrainingGroup[];
    active: (filter: SetFilter) => boolean;
    onSelect: (filter: SetFilter) => void;
}) {
    const rows: { role: Role; title: string; list: Item[] }[] = [
        { role: "train", title: "Trained on", list: items(groups, "train") },
        { role: "test", title: "Tested on", list: items(groups, "test") },
        { role: "unused", title: "Not used", list: items(groups, "unused") },
    ];

    return (
        <div className="flex shrink-0 flex-wrap gap-x-8 gap-y-2 border-b px-4 py-2.5 text-[13px] sm:px-6">
            {rows
                .filter((r) => r.list.length > 0)
                .map((r) => (
                    <div
                        key={r.role}
                        className="flex min-w-0 flex-wrap items-center gap-x-1 gap-y-1"
                    >
                        <span className="mr-1.5 text-muted-foreground">
                            {r.title}{" "}
                            <span
                                className="font-medium text-foreground tabular-nums"
                                title={`${number(sum(r.list, "cells"))} cells`}
                            >
                                {number(sum(r.list, "pages"))}
                            </span>{" "}
                            pages ·
                        </span>
                        {r.list.map((item) => (
                            <button
                                key={item.key}
                                type="button"
                                title={`${item.hint}. ${number(item.pages)} pages, ${number(item.cells)} cells.`}
                                onClick={() => onSelect(item.filter)}
                                className={cn(
                                    "h-6 rounded-full border px-2.5 text-xs whitespace-nowrap transition-colors",
                                    active(item.filter)
                                        ? "border-primary bg-primary text-primary-foreground"
                                        : "border-border text-muted-foreground hover:bg-muted hover:text-foreground",
                                )}
                            >
                                {item.label}{" "}
                                <span
                                    className={cn(
                                        "tabular-nums",
                                        !active(item.filter) &&
                                            "text-foreground",
                                    )}
                                >
                                    {number(item.pages)}
                                </span>
                            </button>
                        ))}
                    </div>
                ))}
        </div>
    );
}
