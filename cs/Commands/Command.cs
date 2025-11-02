namespace ipk25chat_client.Commands;

public class Command
{
    public CommandType Type { get; set; }
    int NumOfParams { get; set; }

    public Command(CommandType type, int numOfParams)
    {
        Type = type;
        NumOfParams = type switch
        {
            CommandType.Auth => 3,
            CommandType.Join => 1,
            CommandType.Rename => 1,
            CommandType.Help => 0,
            _ => 0
        };
    }
}