import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"
import * as React from "react"

import { cn } from "@/lib/utils"

const buttonVariants = cva(
  "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl font-display text-base font-semibold transition-colors disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive",
  {
    variants: {
      variant: {
        default:
          "press bg-primary text-primary-foreground [--edge:var(--primary-edge)] hover:brightness-110",
        destructive:
          "press bg-destructive text-white [--edge:var(--destructive-edge)] hover:brightness-110 focus-visible:ring-destructive/40",
        outline:
          "press border-2 border-input bg-background text-foreground [--edge:var(--input)] hover:border-primary hover:text-primary hover:[--edge:var(--primary)]",
        secondary:
          "press bg-secondary text-secondary-foreground [--edge:var(--input)] hover:brightness-95 dark:hover:brightness-110",
        ghost: "hover:bg-accent hover:text-accent-foreground",
        link: "text-primary underline-offset-4 hover:underline",
        // Di atas bidang warna cerah.
        ink: "press bg-ink text-white [--edge:rgb(0_0_0/0.35)] hover:brightness-150",
        paper: "press bg-white text-ink [--edge:rgb(0_0_0/0.18)] hover:brightness-95",
      },
      size: {
        default: "h-10 px-4 py-2 [--depth:3px] has-[>svg]:px-3.5",
        sm: "h-9 rounded-lg px-3 text-[0.9375rem] [--depth:2px] has-[>svg]:px-2.5",
        lg: "h-13 rounded-2xl px-7 text-lg [--depth:4px] has-[>svg]:px-5",
        icon: "size-10 [--depth:3px]",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

function Button({
  className,
  variant,
  size,
  asChild = false,
  ...props
}: React.ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    asChild?: boolean
  }) {
  const Comp = asChild ? Slot : "button"

  return (
    <Comp
      data-slot="button"
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    />
  )
}

export { Button, buttonVariants }
