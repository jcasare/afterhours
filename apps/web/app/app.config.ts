export default defineAppConfig({
  ui: {
    colors: {
      primary: 'volt',
      secondary: 'ink',
      success: 'mint',
      info: 'sky',
      warning: 'amber',
      error: 'rose',
      neutral: 'ink',
    },
    button: {
      slots: { base: 'font-semibold tracking-tight' },
      compoundVariants: [
        { color: 'primary', variant: 'solid', class: 'text-on-primary hover:bg-primary-hover' },
      ],
    },
  },
})
