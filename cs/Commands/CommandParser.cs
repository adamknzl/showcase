namespace ipk25chat_client.Commands;

public class CommandParser
{
    public string CommandFull { get; }
    public Config Config { get; }
    
    public CommandType CommandType { get; private set; }
    public string? Username { get; private set; }
    public string? DisplayName { get; private set; }
    public string? Secret { get; private set; }
    public string? ChannelId { get; private set; }
    public string? MessageContent { get; private set; }

    // Processes individual user-given commands
    public CommandParser(string commandFull, Config config)
    {
        CommandFull = commandFull;
        Config = config;

        string[] splitCommandFull = ParseCommand(CommandFull);

        // Filling attributes based on command.
        switch (splitCommandFull[0])
        {
            case "/auth":
                CommandType = CommandType.Auth;
                Username = splitCommandFull[1];
                Secret = splitCommandFull[2];
                DisplayName = splitCommandFull[3];

                config.Username = Username;
                config.Secret = Secret;
                config.DisplayName = DisplayName;
                break;
            case "/join":
                CommandType = CommandType.Join;
                ChannelId = splitCommandFull[1];
                
                config.ChannelId = ChannelId;
                break;
            // Local renaming of user.
            case "/rename":
                CommandType = CommandType.Rename;
                DisplayName = splitCommandFull[1];
                
                Config.DisplayName = DisplayName;
                break;
            case "/help":
                CommandType = CommandType.Help;
                Console.WriteLine("\nAvailable commands:");
                Console.WriteLine("/auth [Username] [Secret] [DisplayName] - Authorizes a user with a Username and Secret, locally sets DisplayName.");
                Console.WriteLine("/join [ChannelID] - Joins a channel with ChannelID.");
                Console.WriteLine("/rename [DisplayName] - Locally changes the display name of the user to be sent with new messages/selected commands.");
                Console.WriteLine("/help - Prints this help message.\n");
                break;
            default:
                CommandType = CommandType.Msg;
                MessageContent = commandFull;
                break;
        }
    }

    public string[] ParseCommand(string command)
    {
        return command.Split(' ', StringSplitOptions.RemoveEmptyEntries);
    }
}