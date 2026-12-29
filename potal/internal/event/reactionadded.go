package event

import (
	"context"
	"log/slog"
	"strings"

	"github.com/getsentry/gib-potato/internal/constants"
	"github.com/getsentry/gib-potato/internal/utils"
	"github.com/getsentry/sentry-go"
	"github.com/slack-go/slack"
	"github.com/slack-go/slack/slackevents"
)

type ReactionAddedEvent struct {
	Type           PotalEventType `json:"type"`
	Amount         int            `json:"amount"`
	Sender         string         `json:"sender"`
	Receivers      []string       `json:"receivers"`
	Channel        string         `json:"channel"`
	Text           string         `json:"text"`
	Reaction       string         `json:"reaction"`
	Timestamp      string         `json:"timestamp"`
	EventTimestamp string         `json:"event_timestamp"`
	Permalink      string         `json:"permalink"`

	ThreadTimestamp string `json:"thread_timestamp,omitempty"`

	IsBot bool `json:"-"`
}

func (e ReactionAddedEvent) isValid() bool {
	return e.Reaction == constants.Potato &&
		!e.IsBot
}

func ProcessReactionEvent(ctx context.Context, e *slackevents.ReactionAddedEvent, sc *slack.Client) *ReactionAddedEvent {
	scope := sentry.ScopeFromContext(ctx)
	ctx, span := sentry.StartSpan(ctx, "Process ReactionAdded Event", sentry.WithOpName("event.process"))
	defer span.Finish()

	_, userSpan := sentry.StartSpan(ctx, "GET https://slack.com/api/users.info", sentry.WithOpName("http.client"))

	// Get the user for the original message
	user, err := sc.GetUserInfo(e.User)
	if err != nil {
		userSpan.Status = sentry.SpanStatusInternalError
		sentry.CaptureError(ctx, err)
		slog.ErrorContext(ctx, "failed to get user", "error", err, "user", e.User)
		return nil
	}
	userSpan.Status = sentry.SpanStatusOK
	userSpan.Finish()

	reactionEvent := ReactionAddedEvent{
		Reaction: e.Reaction,
		IsBot:    user.IsBot,
	}

	if !reactionEvent.isValid() {
		span.Status = sentry.SpanStatusInvalidArgument
		return nil
	}

	_, conversationsSpan := sentry.StartSpan(ctx, "GET https://slack.com/api/conversations.replies", sentry.WithOpName("http.client"))

	conversationReplies, _, _, err := sc.GetConversationReplies(&slack.GetConversationRepliesParameters{
		ChannelID: e.Item.Channel,
		Timestamp: e.Item.Timestamp,
		Limit:     1,
	})
	if err != nil {
		conversationsSpan.Status = sentry.SpanStatusInternalError
		span.Status = sentry.SpanStatusInternalError
		sentry.CaptureError(ctx, err)
		slog.ErrorContext(ctx, "failed to get conversation replies", "error", err, "channel", e.Item.Channel)
		return nil
	}
	conversationsSpan.Status = sentry.SpanStatusOK
	conversationsSpan.Finish()

	if len(conversationReplies) == 0 {
		return nil
	}
	var text strings.Builder
	text.WriteString(conversationReplies[0].Text)
	for _, block := range conversationReplies[0].Blocks.BlockSet {
		if section, ok := block.(*slack.SectionBlock); ok {
			if section.Text != nil {
				text.WriteString(" " + section.Text.Text)
			}
			for _, field := range section.Fields {
				text.WriteString(" " + field.Text)
			}
		}
	}
	threadTimestamp := conversationReplies[0].ThreadTimestamp

	_, permaLinkSpan := sentry.StartSpan(ctx, "GET https://slack.com/api/chat.getPermalink", sentry.WithOpName("http.client"))

	// Get the permalink for the original message
	permalink, err := sc.GetPermalink(&slack.PermalinkParameters{
		Channel: e.Item.Channel,
		Ts:      e.Item.Timestamp,
	})
	if err != nil {
		permaLinkSpan.Status = sentry.SpanStatusInternalError
		sentry.CaptureError(ctx, err)
		slog.ErrorContext(ctx, "failed to get permalink", "error", err, "channel", e.Item.Channel)
	} else {
		permaLinkSpan.Status = sentry.SpanStatusOK
	}
	permaLinkSpan.Finish()

	reactionEvent = ReactionAddedEvent{
		Type:            reactionAdded,
		Amount:          1, // Amount is always 1 for reactions
		Sender:          e.User,
		Receivers:       utils.ReactionReceivers(text.String(), e.User, e.ItemUser),
		Channel:         e.Item.Channel,
		Text:            utils.ScrubText(text.String()),
		Reaction:        ":" + e.Reaction + ":",
		Permalink:       permalink,
		Timestamp:       e.Item.Timestamp,
		EventTimestamp:  e.EventTimestamp,
		ThreadTimestamp: threadTimestamp,
	}

	span.Status = sentry.SpanStatusOK

	scope.SetContext("event", sentry.Context{"data": reactionEvent})
	scope.SetTag("event_type", reactionAdded.String())

	return &reactionEvent
}
