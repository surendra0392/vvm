<?php

namespace App\Enums;

enum ActivityType: string
{
    case FirstLookLaunch = 'first_look_launch';
    case PosterLaunch = 'poster_launch';
    case TeaserPromotion = 'teaser_promotion';
    case TrailerPromotion = 'trailer_promotion';
    case SocialMediaCampaign = 'social_media_campaign';
    case InfluencerCollaboration = 'influencer_collaboration';
    case CelebrityCollaboration = 'celebrity_collaboration';
    case PressMeet = 'press_meet';
    case MediaInterview = 'media_interview';
    case PremiereEvent = 'premiere_event';
    case TheatricalPromotion = 'theatrical_promotion';
    case AudienceReactionCampaign = 'audience_reaction_campaign';
    case PostReleasePromotion = 'post_release_promotion';
}
