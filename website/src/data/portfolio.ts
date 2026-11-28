/**
 * PORTFOLIO — edit samples hosted on Vimeo.
 *
 * Each sample is a vertical (9:16) video that shows a 16:9 long-form edit:
 * before/after comparisons, timeline breakdowns, or a podcast cut. Posters are
 * local (public/media/samples/<vimeoId>.webp); the Vimeo player loads only
 * when a visitor presses play.
 *
 * To add a sample:
 *   1. Upload to Vimeo (public or unlisted).
 *   2. Save a poster: public/media/samples/<vimeoId>.webp (540×960).
 *   3. Add an entry below. Set `client` only with the client's approval.
 */

export type Category = 'Before & after' | 'Timeline breakdown' | 'Podcast';

export interface Sample {
  vimeoId: string;
  title: string;
  category: Category;
  /** What the sample shows, one line. */
  description: string;
  /** Length in seconds. */
  duration: number;
  client?: string;
  featured?: boolean;
}

/** Order = display order (as supplied by the owner). */
export const samples: Sample[] = [
  { vimeoId: '1250849569', title: 'Before & after: talking-head', category: 'Before & after', description: 'Raw recording against the finished edit — grade, framing, pacing and polish.', duration: 26, featured: true },
  { vimeoId: '1250849625', title: 'Storyboard to final cut', category: 'Podcast', description: 'A podcast edit planned on a storyboard, then built shot by shot on the timeline.', duration: 34, featured: true },
  { vimeoId: '1250849536', title: 'Podcast trailer', category: 'Podcast', description: 'A trailer cut from a long podcast episode, with the full timeline behind it.', duration: 44, featured: true },
  { vimeoId: '1250849601', title: 'Before & after: founder video', category: 'Before & after', description: 'A plain founder recording turned into a branded, captioned edit.', duration: 47, featured: true },
  { vimeoId: '1250849513', title: 'Before & after: on-camera expert', category: 'Before & after', description: 'Original footage next to our edit — colour, motion and sound.', duration: 11 },
  { vimeoId: '1250849478', title: 'Before & after: studio set', category: 'Before & after', description: 'From a flat studio recording to a styled, finished frame.', duration: 12 },
  { vimeoId: '1250849453', title: 'Timeline breakdown: captions & motion', category: 'Timeline breakdown', description: 'The layers behind a talking-head edit: captions, motion graphics, camera moves and SFX.', duration: 11 },
  { vimeoId: '1250849429', title: 'What makes this video work', category: 'Timeline breakdown', description: 'An annotated timeline: blur transitions, fake camera moves, motion graphics and SFX.', duration: 17, featured: true },
  { vimeoId: '1250849405', title: 'Timeline breakdown: transitions & SFX', category: 'Timeline breakdown', description: 'Every transition, graphic and sound effect labelled on the edit.', duration: 9 },
  { vimeoId: '1250849385', title: 'Timeline breakdown: interior talking-head', category: 'Timeline breakdown', description: 'The full multi-track timeline of a talking-head video.', duration: 23 },
  { vimeoId: '1250849238', title: 'Timeline breakdown: creator video', category: 'Timeline breakdown', description: 'Cuts, B-roll and graphics laid out across the timeline.', duration: 56, featured: true },
  { vimeoId: '1250849320', title: 'Timeline breakdown: home-office talking-head', category: 'Timeline breakdown', description: 'How a straight-to-camera recording is layered into a finished edit.', duration: 50 },
  { vimeoId: '1250849287', title: 'Timeline breakdown: lifestyle talking-head', category: 'Timeline breakdown', description: 'B-roll, captions and sound design stacked under one talking-head video.', duration: 44 },
  { vimeoId: '1250849202', title: 'Original vs our edit: captions', category: 'Before & after', description: 'The original next to our version with animated captions and pacing.', duration: 24 },
  { vimeoId: '1250849048', title: 'Original vs our edit: motion graphics', category: 'Before & after', description: 'Data and social stats brought to life with motion graphics.', duration: 21 },
  { vimeoId: '1250848847', title: 'Original vs our edit: premium look', category: 'Before & after', description: 'The same recording, re-cut and graded for a premium finish.', duration: 17 },
  { vimeoId: '1250848907', title: 'Original vs our edit: studio talking-head', category: 'Before & after', description: 'From the raw take to a clean, cinematic edit.', duration: 17 },
];

export const categories: Category[] = ['Before & after', 'Timeline breakdown', 'Podcast'];

export const hasRealWork = samples.length > 0;
export const posterOf = (s: Sample) => `/media/samples/${s.vimeoId}.webp`;
export const vimeoUrl = (s: Sample) => `https://vimeo.com/${s.vimeoId}`;
/** Player URL: autoplay on open, minimal chrome, Do Not Track. */
export const playerUrl = (s: Sample) =>
  `https://player.vimeo.com/video/${s.vimeoId}?autoplay=1&title=0&byline=0&portrait=0&dnt=1`;
export const fmtDuration = (sec: number) => `${Math.floor(sec / 60)}:${String(sec % 60).padStart(2, '0')}`;

/** Hero/showreel: no dedicated reel yet; the showreel card features samples instead. */
export const showreel = {
  /** Set to '/media/showreel/reel.mp4' (16:9, muted, < 6 MB) to play a reel in the hero. */
  src: '' as string,
  poster: '/media/placeholders/showreel.svg',
  placeholder: true,
};
