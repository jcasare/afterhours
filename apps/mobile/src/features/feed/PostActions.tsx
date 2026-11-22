import { useState } from 'react'
import { Sheet, SheetItem } from '@/components/Sheet'
import { haptics } from '@/lib/haptics'
import { useBlock, useDeletePost, useReport } from './api'
import { REPORT_REASONS, type Post } from './types'


type Step = 'menu' | 'report' | 'done' | null

export function PostActions({ post, open, onClose }: { post: Post; open: boolean; onClose: () => void }) {
  const [step, setStep] = useState<Step>('menu')
  const remove = useDeletePost()
  const report = useReport()
  const block = useBlock()

  const close = () => {
    setStep('menu')
    onClose()
  }

  const finish = () => {
    haptics.success()
    setStep('done')
  }

  return (
    <Sheet
      open={open}
      onClose={close}
      title={step === 'report' ? 'Why are you reporting this?' : step === 'done' ? 'Thanks for keeping campus safe' : undefined}
    >
      {step === 'menu' ? (
        <>
          {post.viewer.can_delete ? (
            <SheetItem label="Delete post" destructive onPress={() => remove.mutate(post, { onSuccess: close })} />
          ) : (
            <>
              <SheetItem label="Report post" destructive onPress={() => setStep('report')} />
              {/* Anonymous authors can't be blocked by name; reporting reaches staff, who can act. */}
              {post.is_anonymous ? null : (
                <SheetItem
                  label={`Block @${post.author.username}`}
                  destructive
                  onPress={() => block.mutate(post.author, { onSuccess: close })}
                />
              )}
            </>
          )}
          <SheetItem label="Cancel" onPress={close} />
        </>
      ) : step === 'report' ? (
        REPORT_REASONS.map((reason) => (
          <SheetItem
            key={reason.value}
            label={reason.label}
            onPress={() => report.mutate({ subject_type: 'post', subject_id: post.id, reason: reason.value }, { onSuccess: finish })}
          />
        ))
      ) : (
        <>
          {post.is_anonymous ? null : (
            <SheetItem
              label={`Also block @${post.author.username}`}
              destructive
              onPress={() => block.mutate(post.author, { onSuccess: close })}
            />
          )}
          <SheetItem label="Done" onPress={close} />
        </>
      )}
    </Sheet>
  )
}
