export interface LessonSummary {
  slug: string
  title: string
  position: number
  completed: boolean
}

export interface Lesson extends LessonSummary {
  sections: { heading: string; paragraphs: string[] }[]
  quizAvailable: boolean
  competencyCheckAvailable: boolean
}
