@blaze(fold: true, safe: ['position'])

{{--
    ACADECARDS toast (overrides Flux's), same look as the AI generator's alert: a colour strip on the
    start edge, an icon chip, a short title for the variant ("Done", "Heads up"...) over the
    message, a close button, and a countdown bar that runs down while the toast is on screen.
    Variants: success, warning, danger, and none (shown with the brand "info" look).
    Keeps every slot, template and data attribute Flux's script fills in.
--}}

@props([
    'position' => 'bottom end',
    'invert' => false,
])

<ui-toast x-data x-on:toast-show.document="! $el.closest('ui-toast-group') && $el.showToast($event.detail)" popover="manual" position="{{ $position }}" wire:ignore>
    <template>
        <div {{ $attributes->only(['class'])->class('group/toast max-w-sm in-[ui-toast-group]:max-w-auto in-[ui-toast-group]:w-xs sm:in-[ui-toast-group]:w-sm') }} data-variant="" data-flux-toast-dialog>
            <div class="relative flex overflow-hidden rounded-2xl border border-zinc-200/80 bg-white/95 p-2.5 ps-4 shadow-2xl shadow-zinc-950/15 backdrop-blur-md dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:shadow-black/40">
                {{-- Colour strip on the start edge --}}
                <span class="absolute inset-y-0 start-0 w-1 bg-brand-500 [[data-variant=success]_&]:bg-green-500 [[data-variant=warning]_&]:bg-amber-400 [[data-variant=danger]_&]:bg-red-500" aria-hidden="true"></span>

                <div class="flex flex-1 items-center gap-3 overflow-hidden has-data-flux-toast-action:gap-2">
                    <div class="flex flex-1 items-center gap-3 py-1 ps-1.5">
                        {{-- Icon chip: one per variant, shown by data-variant --}}
                        <span class="toast-icon flex size-10 shrink-0 items-center justify-center rounded-full ring-4
                            bg-brand-500/10 text-brand-600 ring-brand-500/[0.06] dark:bg-brand-500/15 dark:text-brand-300
                            [[data-variant=success]_&]:ring-green-500/[0.07] [[data-variant=warning]_&]:ring-amber-400/10 [[data-variant=danger]_&]:ring-red-500/[0.07]
                            [[data-variant=success]_&]:bg-green-500/10 [[data-variant=success]_&]:text-green-600 dark:[[data-variant=success]_&]:bg-green-500/15 dark:[[data-variant=success]_&]:text-green-300
                            [[data-variant=warning]_&]:bg-amber-400/15 [[data-variant=warning]_&]:text-amber-600 dark:[[data-variant=warning]_&]:text-amber-300
                            [[data-variant=danger]_&]:bg-red-500/10 [[data-variant=danger]_&]:text-red-600 dark:[[data-variant=danger]_&]:bg-red-500/15 dark:[[data-variant=danger]_&]:text-red-300" aria-hidden="true">
                            {{-- Success --}}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="hidden size-5 [[data-variant=success]_&]:block">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                            {{-- Warning --}}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="hidden size-5 [[data-variant=warning]_&]:block">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                            </svg>
                            {{-- Danger --}}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="hidden size-5 [[data-variant=danger]_&]:block">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                            </svg>
                            {{-- Info / no variant --}}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5 [[data-variant=success]_&]:hidden [[data-variant=warning]_&]:hidden [[data-variant=danger]_&]:hidden">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
                            </svg>
                        </span>

                        <div class="min-w-0 group/body">
                            {{-- Short title for the variant; hidden when a toast brings its own heading --}}
                            <p class="text-[13px] font-semibold tracking-wide text-brand-700 group-has-[[data-toast-heading]:not(:empty)]/body:hidden dark:text-brand-200
                                [[data-variant=success]_&]:text-green-700 dark:[[data-variant=success]_&]:text-green-300
                                [[data-variant=warning]_&]:text-amber-700 dark:[[data-variant=warning]_&]:text-amber-300
                                [[data-variant=danger]_&]:text-red-700 dark:[[data-variant=danger]_&]:text-red-300">
                                <span class="[[data-variant=success]_&]:hidden [[data-variant=warning]_&]:hidden [[data-variant=danger]_&]:hidden">{{ __('Note') }}</span>
                                <span class="hidden [[data-variant=success]_&]:inline">{{ __('Done') }}</span>
                                <span class="hidden [[data-variant=warning]_&]:inline">{{ __('Heads up') }}</span>
                                <span class="hidden [[data-variant=danger]_&]:inline">{{ __('Something went wrong') }}</span>
                            </p>

                            {{-- Heading --}}
                            <div data-toast-heading class="text-sm font-semibold text-zinc-900 dark:text-white [&:not(:empty)+div]:font-normal [&:not(:empty)+div]:text-zinc-500 [&:not(:empty)+div]:dark:text-zinc-300 [&:not(:empty)]:pb-0.5"><slot name="heading"></slot></div>

                            {{-- Text --}}
                            <div class="text-sm text-pretty text-zinc-600 dark:text-zinc-300"><slot name="text"></slot></div>

                            {{-- Link --}}
                            <template name="link">
                                <a class="mt-1 block text-sm font-medium text-[var(--color-accent-content)] underline decoration-[color-mix(in_oklab,var(--color-accent-content),transparent_75%)] underline-offset-4 hover:decoration-current"><slot name="text"></slot></a>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        {{-- Action --}}
                        <template name="action">
                            <div class="flex items-center" data-flux-toast-action>
                                <button type="button" data-flux-toast-action-button class="relative inline-flex h-8 items-center justify-center gap-2 rounded-full bg-brand-500/10 px-3.5 text-sm font-semibold whitespace-nowrap text-brand-700 hover:bg-brand-500/15 data-loading:pointer-events-none dark:text-brand-200 [&[data-loading]_[data-flux-loading-indicator]]:opacity-100 [&[data-loading]_[data-flux-toast-action-label]]:opacity-0">
                                    <span class="transition-opacity" data-flux-toast-action-label></span>
                                    <span class="absolute inset-0 flex items-center justify-center opacity-0 transition-opacity" data-flux-loading-indicator>
                                        <svg class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                                        </svg>
                                    </span>
                                </button>

                                <a data-flux-toast-action-link class="inline-flex h-8 items-center justify-center gap-2 rounded-full bg-brand-500/10 px-3.5 text-sm font-semibold whitespace-nowrap text-brand-700 hover:bg-brand-500/15 dark:text-brand-200">
                                    <span data-flux-toast-action-label></span>
                                </a>
                            </div>
                        </template>

                        {{-- Close button --}}
                        <ui-close class="flex items-center">
                            <button type="button" class="inline-flex size-8 items-center justify-center rounded-full text-zinc-400 transition hover:bg-zinc-800/5 hover:text-zinc-800 dark:text-zinc-500 dark:hover:bg-white/10 dark:hover:text-white" aria-label="{{ __('Close') }}">
                                <svg class="size-4.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"></path>
                                </svg>
                            </button>
                        </ui-close>
                    </div>
                </div>

                {{-- Time left before the toast closes by itself --}}
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1 bg-zinc-100 dark:bg-zinc-700/60" aria-hidden="true">
                    <div class="toast-timer h-full bg-brand-500 [[data-variant=success]_&]:bg-green-500 [[data-variant=warning]_&]:bg-amber-400 [[data-variant=danger]_&]:bg-red-500"></div>
                </div>
            </div>
        </div>
    </template>
</ui-toast>
