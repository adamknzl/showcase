namespace ipk25chat_client.Messages
{
    // Class defining the message sent from or to the server.
    public abstract class Message
    {
        public MessageType Type { get; init; }
        public bool IsValid { get; init; }
    }

    public class ReplyMessage : Message
    {
        public string Polarity { get; init; } = String.Empty;
        public string Content { get; init; } = String.Empty;
    }
}